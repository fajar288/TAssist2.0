import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:http/http.dart' as http;
import 'package:tassist/core/api_client.dart';
import 'package:tassist/core/offline_app_cache.dart';
import 'package:tassist/core/offline_fetch.dart';
import 'package:tassist/features/analytics/data/analytics_service.dart';
import 'package:tassist/features/auth/data/auth_service.dart';
import 'package:tassist/features/dosen/data/dosen_service.dart';
import 'package:tassist/features/main_mahasiswa/data/mahasiswa_service.dart';
import 'package:tassist/features/notifikasi/data/notifikasi_service.dart';
import 'package:tassist/theme/app_theme.dart';
import 'package:tassist/widgets/offline_banner.dart';

class _FakeStorage implements FlutterSecureStorage {
  _FakeStorage(this.token, {this.userId = '10'});

  final String? token;
  final String? userId;
  bool deletedAll = false;

  @override
  dynamic noSuchMethod(Invocation invocation) {
    if (invocation.memberName == #read) {
      final key = invocation.namedArguments[#key];
      if (key == AuthTokenStore.tokenKey) return Future<String?>.value(token);
      if (key == 'user_id') return Future<String?>.value(userId);
      return Future<String?>.value(null);
    }
    if (invocation.memberName == #deleteAll) {
      deletedAll = true;
      return Future<void>.value();
    }
    return super.noSuchMethod(invocation);
  }
}

class _StubApiClient implements ApiClient {
  _StubApiClient({FlutterSecureStorage? storage})
      : tokenStore = AuthTokenStore(storage: storage ?? _FakeStorage('tok'));

  @override
  final AuthTokenStore tokenStore;

  @override
  Future<void> Function()? onSessionExpired;

  final Map<String, Map<String, dynamic>> responses = {};
  Object? errorToThrow;

  @override
  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
    bool authenticated = true,
    bool retryOnUnauthorized = true,
    bool expireSessionOnUnauthorized = true,
  }) async {
    if (errorToThrow != null) throw errorToThrow!;
    return responses[path] ?? <String, dynamic>{'success': true, 'data': null};
  }

  @override
  Future<Map<String, dynamic>> post(
    String path, {
    Object? body,
    Map<String, dynamic>? query,
    bool authenticated = true,
    bool retryOnUnauthorized = true,
    bool expireSessionOnUnauthorized = true,
  }) async {
    if (errorToThrow != null) throw errorToThrow!;
    return responses[path] ?? <String, dynamic>{'success': true};
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  GoogleFonts.config.allowRuntimeFetching = false;

  group('T-67 OfflineAppCache & fetchWithCache', () {
    test('scopes cache entries per user_id and clears properly', () async {
      String currentUser = '10';
      final cache = OfflineAppCache(
        backend: InMemoryOfflineCacheBackend(),
        userIdProvider: () async => currentUser,
      );

      await cache.write('mahasiswa_jadwal', [
        {'jadwal_id': 1, 'tanggal': '2026-12-05'},
      ]);

      final u10 = await cache.read('mahasiswa_jadwal');
      expect(u10, isNotNull);
      expect((u10!.payload as List).length, 1);

      currentUser = '20';
      expect(await cache.read('mahasiswa_jadwal'), isNull);

      await cache.write('mahasiswa_jadwal', [
        {'jadwal_id': 2, 'tanggal': '2026-12-06'},
      ]);

      await cache.clearForUser('10');
      currentUser = '10';
      expect(await cache.read('mahasiswa_jadwal'), isNull);

      currentUser = '20';
      expect(await cache.read('mahasiswa_jadwal'), isNotNull);

      await cache.clearAll();
      expect(await cache.read('mahasiswa_jadwal'), isNull);
    });

    test('isOfflineError classifies connectivity failures vs HTTP/auth errors', () {
      expect(isOfflineError(const ApiException('Timeout')), isTrue);
      expect(isOfflineError(const SocketException('No route')), isTrue);
      expect(isOfflineError(TimeoutException('timed out')), isTrue);
      expect(isOfflineError(http.ClientException('failed')), isTrue);

      expect(
        isOfflineError(const ApiException('Validation', statusCode: 422)),
        isFalse,
      );
      expect(
        isOfflineError(const ApiException('Server error', statusCode: 500)),
        isFalse,
      );
      expect(isOfflineError(const SessionExpiredException()), isFalse);
    });

    test('fetchWithCache falls back to cache on offline error and rethrows HTTP errors', () async {
      final cache = OfflineAppCache(
        backend: InMemoryOfflineCacheBackend(),
        userIdProvider: () async => '10',
      );

      final fresh = await fetchWithCache<List<String>>(
        key: 'sample_list',
        cache: cache,
        remote: () async => ['a', 'b'],
        toJson: (v) => v,
        fromJson: (j) => List<String>.from(j as List),
      );
      expect(fresh.isFromCache, isFalse);
      expect(fresh.data, ['a', 'b']);

      final offline = await fetchWithCache<List<String>>(
        key: 'sample_list',
        cache: cache,
        remote: () async => throw const ApiException('Gagal terhubung ke server'),
        toJson: (v) => v,
        fromJson: (j) => List<String>.from(j as List),
      );
      expect(offline.isFromCache, isTrue);
      expect(offline.data, ['a', 'b']);
      expect(offline.cachedAt, isNotNull);

      await expectLater(
        () => fetchWithCache<List<String>>(
          key: 'sample_list',
          cache: cache,
          remote: () async => throw const ApiException('Forbidden', statusCode: 403),
          toJson: (v) => v,
          fromJson: (j) => List<String>.from(j as List),
        ),
        throwsA(isA<ApiException>()),
      );
    });
  });

  group('T-67 Service Offline Caching', () {
    late _FakeStorage storage;
    late _StubApiClient client;
    late OfflineAppCache cache;

    setUp(() {
      storage = _FakeStorage('valid-token', userId: '42');
      client = _StubApiClient(storage: storage);
      cache = OfflineAppCache(
        backend: InMemoryOfflineCacheBackend(),
        userIdProvider: () async => '42',
      );
    });

    test('MahasiswaService caches bimbingan, jadwal, progres, and availability', () async {
      final service = MahasiswaService(client: client, offlineCache: cache);

      client.responses['/mahasiswa/bimbingan'] = {
        'success': true,
        'data': [
          {
            'bimbingan_id': 7,
            'status_bimbingan': 'aktif',
            'dosen': {'dosen_id': 3, 'nama': 'Dr. Budi'},
          },
        ],
      };
      client.responses['/mahasiswa/jadwal'] = {
        'success': true,
        'data': [
          {
            'jadwal_id': 11,
            'tanggal': '2026-12-10',
            'waktu_mulai': '09:00',
            'waktu_selesai': '10:00',
            'status_konfirmasi': 'dikonfirmasi',
          },
        ],
      };
      client.responses['/mahasiswa/progres'] = {
        'success': true,
        'data': {
          'bimbingan_id': 7,
          'status_bimbingan': 'aktif',
          'progres': [
            {
              'progress_id': 5,
              'persentase': 65,
              'status_progress': 'Bab 3',
              'checklist': [
                {'checklist_id': 1, 'nama_item': 'Draft Bab 3', 'is_selesai': true},
              ],
            },
          ],
        },
      };
      client.responses['/mahasiswa/dosen/3/ketersediaan'] = {
        'success': true,
        'data': {
          'mingguan': [
            {'hari': 'Senin', 'waktu_mulai': '09:00', 'waktu_selesai': '11:00'},
          ],
          'khusus': [],
        },
      };

      expect(await service.hasActiveBimbingan(), isTrue);
      expect((await service.getJadwalWithCache()).isFromCache, isFalse);
      expect((await service.getProgresWithCache()).isFromCache, isFalse);
      expect((await service.getDosenKetersediaanWithCache(3)).isFromCache, isFalse);

      // Go offline
      client.errorToThrow = const ApiException('Koneksi ke server timeout.');

      expect(await service.hasActiveBimbingan(), isTrue);

      final jadwalCached = await service.getJadwalWithCache();
      expect(jadwalCached.isFromCache, isTrue);
      expect(jadwalCached.data.first['jadwal_id'], 11);

      final progresCached = await service.getProgresWithCache();
      expect(progresCached.isFromCache, isTrue);
      expect((progresCached.data['progres'] as List).first['persentase'], 65);

      final availCached = await service.getDosenKetersediaanWithCache(3);
      expect(availCached.isFromCache, isTrue);
      expect((availCached.data['mingguan'] as List).length, 1);
    });

    test('NotifikasiService caches notifications and filters unread offline', () async {
      final service = NotifikasiService(client: client, offlineCache: cache);

      client.responses['/notifikasi'] = {
        'success': true,
        'data': {
          'unread_count': 1,
          'notifikasi': [
            {'notifikasi_id': 1, 'judul': 'Baru', 'is_read': false},
            {'notifikasi_id': 2, 'judul': 'Lama', 'is_read': true},
          ],
        },
      };

      final online = await service.getNotifikasiWithCache(unreadOnly: false);
      expect(online.isFromCache, isFalse);
      expect(service.extractNotifikasiList(online.data).length, 2);

      // Go offline
      client.errorToThrow = const ApiException('Gagal terhubung ke server');

      final offlineAll = await service.getNotifikasiWithCache(unreadOnly: false);
      expect(offlineAll.isFromCache, isTrue);
      expect(service.extractNotifikasiList(offlineAll.data).length, 2);

      final offlineUnread = await service.getNotifikasiWithCache(unreadOnly: true);
      expect(offlineUnread.isFromCache, isTrue);
      final unreadList = service.extractNotifikasiList(offlineUnread.data);
      expect(unreadList.length, 1);
      expect(unreadList.first['notifikasi_id'], 1);

      final unreadCount = await service.getUnreadCountWithCache();
      expect(unreadCount.isFromCache, isTrue);
      expect(unreadCount.data, 1);
    });

    test('DosenService & AnalyticsService cache dashboard, schedule, students, progress, and risk', () async {
      final dosenService = DosenService(client: client, offlineCache: cache);
      final analyticsService =
          AnalyticsService(client: client, offlineCache: cache);

      client.responses['/dosen/profile'] = {
        'success': true,
        'data': {
          'user': {'nama': 'Dr. Sari'},
          'dosen': {'bidang_keahlian': 'AI'},
        },
      };
      client.responses['/dosen/permohonan'] = {
        'success': true,
        'data': [
          {'permohonan_id': 9, 'status': 'menunggu'},
        ],
      };
      client.responses['/dosen/jadwal'] = {
        'success': true,
        'data': [
          {'jadwal_id': 21, 'status_konfirmasi': 'menunggu'},
        ],
      };
      client.responses['/dosen/mahasiswa-bimbingan'] = {
        'success': true,
        'data': [
          {'bimbingan_id': 7, 'status_bimbingan': 'aktif'},
        ],
      };
      client.responses['/dosen/mahasiswa-bimbingan/7/progres'] = {
        'success': true,
        'data': {
          'progres': [
            {'progress_id': 3, 'persentase': 80, 'status_progress': 'Bab 4'},
          ],
        },
      };
      client.responses['/dosen/analytics/risk'] = {
        'success': true,
        'data': [
          {
            'bimbingan_id': 7,
            'mahasiswa': {'nama': 'Andi'},
            'risiko': {'skor': 45, 'level': 'perlu_perhatian', 'sinyal': []},
          },
        ],
      };

      await dosenService.getProfileWithCache();
      await dosenService.getPermohonanListWithCache();
      await dosenService.getJadwalListWithCache();
      await dosenService.getMahasiswaBimbinganListWithCache();
      await dosenService.getProgresMahasiswaWithCache(7);
      await analyticsService.getDosenRiskIndicatorsWithCache();

      client.errorToThrow = const ApiException('Gagal terhubung ke server');

      expect((await dosenService.getProfileWithCache()).isFromCache, isTrue);
      expect(
        (await dosenService.getPermohonanListWithCache()).data.first['permohonan_id'],
        9,
      );
      expect(
        (await dosenService.getJadwalListWithCache()).data.first['jadwal_id'],
        21,
      );
      expect(
        (await dosenService.getMahasiswaBimbinganListWithCache()).data.first['bimbingan_id'],
        7,
      );
      expect(
        (await dosenService.getProgresMahasiswaWithCache(7)).isFromCache,
        isTrue,
      );

      final riskCached = await analyticsService.getDosenRiskIndicatorsWithCache();
      expect(riskCached.isFromCache, isTrue);
      expect(riskCached.data.first.bimbinganId, 7);
      expect(riskCached.data.first.risiko.level, 'perlu_perhatian');
    });

    test('AuthService.logout clears offline cache', () async {
      final authService = AuthService(
        client: client,
        storage: storage,
        offlineCache: cache,
      );

      await cache.write('mahasiswa_jadwal', [
        {'jadwal_id': 99},
      ]);
      expect(await cache.read('mahasiswa_jadwal'), isNotNull);

      await authService.logout();

      expect(storage.deletedAll, isTrue);
      expect(await cache.read('mahasiswa_jadwal'), isNull);
    });
  });

  group('T-67 OfflineBanner widget', () {
    testWidgets('renders offline message, sync time, and retry callback', (tester) async {
      var retried = false;
      final now = DateTime.now();

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          darkTheme: AppTheme.darkTheme,
          home: Scaffold(
            body: OfflineBanner(
              cachedAt: now,
              onRetry: () => retried = true,
            ),
          ),
        ),
      );

      expect(find.text('Mode offline - menampilkan data tersimpan.'), findsOneWidget);
      expect(find.textContaining('Terakhir sinkron: Hari ini,'), findsOneWidget);
      expect(
        find.text('Perubahan data membutuhkan koneksi internet.'),
        findsOneWidget,
      );

      await tester.tap(find.byTooltip('Coba muat ulang'));
      expect(retried, isTrue);
    });

    testWidgets('renders cleanly in dark mode', (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          darkTheme: AppTheme.darkTheme,
          themeMode: ThemeMode.dark,
          home: const Scaffold(
            body: OfflineBanner(),
          ),
        ),
      );

      expect(find.text('Mode offline - menampilkan data tersimpan.'), findsOneWidget);
    });
  });
}
