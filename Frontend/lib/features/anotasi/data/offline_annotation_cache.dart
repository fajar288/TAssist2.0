import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';
import 'package:sqflite/sqflite.dart';

import '../../../model/annotation_model.dart';
import 'annotation_service.dart';

class OfflineSyncResult {
  final int syncedCount;
  final int newFromOthersCount;

  const OfflineSyncResult({
    required this.syncedCount,
    required this.newFromOthersCount,
  });
}

/// T-45 (F-DOC-08): Local SQLite + file cache for PDF documents and offline
/// annotation drafts. Guarded by `kIsWeb` so Flutter Web degrades safely.
class OfflineAnnotationCache {
  OfflineAnnotationCache._();

  static final OfflineAnnotationCache instance = OfflineAnnotationCache._();

  Database? _db;

  bool get _isSupportedPlatform =>
      !kIsWeb && (Platform.isAndroid || Platform.isIOS || Platform.isMacOS);

  Future<Database?> _getDb() async {
    if (!_isSupportedPlatform) return null;
    if (_db != null) return _db;

    try {
      final dbRoot = await getDatabasesPath();
      final dbPath = '$dbRoot/tassist_offline_cache.db';

      _db = await openDatabase(
        dbPath,
        version: 2,
        onCreate: (db, version) async {
          await db.execute('''
            CREATE TABLE cached_pdfs (
              versi_id INTEGER PRIMARY KEY,
              file_path TEXT NOT NULL,
              cached_at TEXT NOT NULL,
              last_sync_at TEXT
            )
          ''');

          await db.execute('''
            CREATE TABLE cached_annotations (
              anotasi_id INTEGER PRIMARY KEY,
              versi_id INTEGER NOT NULL,
              payload_json TEXT NOT NULL,
              updated_at TEXT
            )
          ''');

          await db.execute('''
            CREATE TABLE draft_annotations (
              local_id INTEGER PRIMARY KEY AUTOINCREMENT,
              versi_id INTEGER NOT NULL,
              halaman INTEGER NOT NULL,
              x REAL NOT NULL,
              y REAL NOT NULL,
              lebar REAL,
              tinggi REAL,
              tipe TEXT NOT NULL,
              konten TEXT NOT NULL,
              data_coretan_json TEXT,
              created_at TEXT NOT NULL,
              synced INTEGER NOT NULL DEFAULT 0
            )
          ''');
        },
        onUpgrade: (db, oldVersion, newVersion) async {
          if (oldVersion < 2) {
            await db.execute('ALTER TABLE draft_annotations ADD COLUMN lebar REAL');
            await db.execute('ALTER TABLE draft_annotations ADD COLUMN tinggi REAL');
            await db.execute('ALTER TABLE draft_annotations ADD COLUMN data_coretan_json TEXT');
          }
        },
      );

      return _db;
    } catch (e) {
      debugPrint('OfflineAnnotationCache: _getDb failed: $e');
      return null;
    }
  }

  Future<String?> cachePdfFromUrl(int versiId, String signedUrl) async {
    if (!_isSupportedPlatform) return null;

    try {
      final response = await http
          .get(Uri.parse(signedUrl))
          .timeout(const Duration(seconds: 30));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return null;
      }

      // Skip caching non-PDF responses as .pdf (T-86)
      final contentType = (response.headers['content-type'] ?? '').toLowerCase();
      final bytes = response.bodyBytes;
      final hasPdfMagic = bytes.length >= 4 &&
          bytes[0] == 0x25 && // %
          bytes[1] == 0x50 && // P
          bytes[2] == 0x44 && // D
          bytes[3] == 0x46; // F
      if (!hasPdfMagic && !contentType.contains('pdf')) {
        return null;
      }

      final dir = await getApplicationDocumentsDirectory();
      final cacheDir = Directory('${dir.path}/offline_pdfs');
      if (!await cacheDir.exists()) {
        await cacheDir.create(recursive: true);
      }

      final file = File('${cacheDir.path}/versi_$versiId.pdf');
      await file.writeAsBytes(bytes, flush: true);

      final db = await _getDb();
      await db?.insert(
        'cached_pdfs',
        {
          'versi_id': versiId,
          'file_path': file.path,
          'cached_at': DateTime.now().toIso8601String(),
        },
        conflictAlgorithm: ConflictAlgorithm.replace,
      );

      return file.path;
    } catch (e) {
      debugPrint('OfflineAnnotationCache: cachePdfFromUrl failed: $e');
      return null;
    }
  }

  Future<String?> getCachedPdfPath(int versiId) async {
    if (!_isSupportedPlatform) return null;

    try {
      final db = await _getDb();
      if (db == null) return null;

      final rows = await db.query(
        'cached_pdfs',
        where: 'versi_id = ?',
        whereArgs: [versiId],
        limit: 1,
      );

      if (rows.isEmpty) return null;

      final path = rows.first['file_path']?.toString();
      if (path == null || path.isEmpty) return null;

      final file = File(path);
      if (!await file.exists()) return null;

      return path;
    } catch (e) {
      debugPrint('OfflineAnnotationCache: getCachedPdfPath failed: $e');
      return null;
    }
  }

  Future<void> saveServerAnnotations(
    int versiId,
    List<AnnotationModel> annotations,
  ) async {
    if (!_isSupportedPlatform) return;

    try {
      final db = await _getDb();
      if (db == null) return;

      final batch = db.batch();
      batch.delete('cached_annotations', where: 'versi_id = ?', whereArgs: [versiId]);

      for (final item in annotations) {
        batch.insert(
          'cached_annotations',
          {
            'anotasi_id': item.anotasiId,
            'versi_id': versiId,
            'payload_json': jsonEncode(item.toJson()),
            'updated_at': DateTime.now().toIso8601String(),
          },
          conflictAlgorithm: ConflictAlgorithm.replace,
        );
      }

      await batch.commit(noResult: true);
      await db.update(
        'cached_pdfs',
        {'last_sync_at': DateTime.now().toIso8601String()},
        where: 'versi_id = ?',
        whereArgs: [versiId],
      );
    } catch (e) {
      debugPrint('OfflineAnnotationCache: saveServerAnnotations failed: $e');
    }
  }

  Future<List<AnnotationModel>> getCachedAnnotations(int versiId) async {
    if (!_isSupportedPlatform) return [];

    try {
      final db = await _getDb();
      if (db == null) return [];

      final rows = await db.query(
        'cached_annotations',
        where: 'versi_id = ?',
        whereArgs: [versiId],
      );

      final list = <AnnotationModel>[];
      for (final row in rows) {
        try {
          final decoded = jsonDecode(row['payload_json'].toString());
          if (decoded is Map) {
            list.add(AnnotationModel.fromJson(Map<String, dynamic>.from(decoded)));
          }
        } catch (e) {
          debugPrint('OfflineAnnotationCache: parse cached annotation failed: $e');
        }
      }

      return list;
    } catch (e) {
      debugPrint('OfflineAnnotationCache: getCachedAnnotations failed: $e');
      return [];
    }
  }

  Future<int> saveDraftAnnotation({
    required int versiId,
    required int halaman,
    required double x,
    required double y,
    double? lebar,
    double? tinggi,
    required String tipe,
    required String konten,
    List<dynamic>? dataCoretan,
  }) async {
    if (!_isSupportedPlatform) return -1;

    try {
      final db = await _getDb();
      if (db == null) return -1;

      return await db.insert('draft_annotations', {
        'versi_id': versiId,
        'halaman': halaman,
        'x': x,
        'y': y,
        'lebar': lebar,
        'tinggi': tinggi,
        'tipe': tipe,
        'konten': konten,
        'data_coretan_json': dataCoretan != null ? jsonEncode(dataCoretan) : null,
        'created_at': DateTime.now().toIso8601String(),
        'synced': 0,
      });
    } catch (e) {
      debugPrint('OfflineAnnotationCache: saveDraftAnnotation failed: $e');
      return -1;
    }
  }

  Future<List<AnnotationModel>> getPendingDraftModels(int versiId) async {
    if (!_isSupportedPlatform) return [];

    try {
      final db = await _getDb();
      if (db == null) return [];

      final rows = await db.query(
        'draft_annotations',
        where: 'versi_id = ? AND synced = 0',
        whereArgs: [versiId],
        orderBy: 'local_id ASC',
      );

      return rows.map((row) {
        final localId = int.tryParse(row['local_id']?.toString() ?? '') ?? 0;
        List<dynamic>? coretan;
        final rawCoretan = row['data_coretan_json']?.toString();
        if (rawCoretan != null && rawCoretan.isNotEmpty) {
          try {
            final decoded = jsonDecode(rawCoretan);
            if (decoded is List) coretan = decoded;
          } catch (_) {}
        }

        return AnnotationModel(
          anotasiId: -localId,
          versiId: versiId,
          userId: 0,
          halaman: int.tryParse(row['halaman']?.toString() ?? '') ?? 1,
          x: double.tryParse(row['x']?.toString() ?? '') ?? 0.0,
          y: double.tryParse(row['y']?.toString() ?? '') ?? 0.0,
          lebar: (row['lebar'] as num?)?.toDouble(),
          tinggi: (row['tinggi'] as num?)?.toDouble(),
          tipe: _parseType(row['tipe']?.toString()),
          konten: row['konten']?.toString(),
          dataCoretan: coretan,
          status: AnnotationStatus.open,
          createdAt: DateTime.tryParse(row['created_at']?.toString() ?? ''),
          authorName: 'Draft Offline',
          authorRole: 'dosen',
          isLocalDraft: true,
        );
      }).toList();
    } catch (e) {
      debugPrint('OfflineAnnotationCache: getPendingDraftModels failed: $e');
      return [];
    }
  }

  Future<OfflineSyncResult> syncDraftsAndCheckConflicts({
    required int versiId,
    required AnnotationService service,
    required bool isDosen,
  }) async {
    if (!_isSupportedPlatform) {
      return const OfflineSyncResult(syncedCount: 0, newFromOthersCount: 0);
    }

    try {
      final db = await _getDb();
      if (db == null) {
        return const OfflineSyncResult(syncedCount: 0, newFromOthersCount: 0);
      }

      final previouslyCached = await getCachedAnnotations(versiId);
      final cachedIds = previouslyCached.map((a) => a.anotasiId).toSet();

      final serverBefore = isDosen
          ? await service.getAnnotationsForDosen(versiId)
          : await service.getAnnotationsForMahasiswa(versiId);

      final newFromOthersCount = previouslyCached.isEmpty
          ? 0
          : serverBefore.where((a) => !cachedIds.contains(a.anotasiId)).length;

      int syncedCount = 0;

      if (isDosen) {
        final pendingRows = await db.query(
          'draft_annotations',
          where: 'versi_id = ? AND synced = 0',
          whereArgs: [versiId],
          orderBy: 'local_id ASC',
        );

        for (final row in pendingRows) {
          final localId = row['local_id'] as int;
          List<dynamic>? coretan;
          final rawCoretan = row['data_coretan_json']?.toString();
          if (rawCoretan != null && rawCoretan.isNotEmpty) {
            try {
              final decoded = jsonDecode(rawCoretan);
              if (decoded is List) coretan = decoded;
            } catch (_) {}
          }

          await service.createAnnotation(
            versiId: versiId,
            halaman: (row['halaman'] as num).toInt(),
            x: (row['x'] as num).toDouble(),
            y: (row['y'] as num).toDouble(),
            lebar: (row['lebar'] as num?)?.toDouble(),
            tinggi: (row['tinggi'] as num?)?.toDouble(),
            tipe: row['tipe'].toString(),
            konten: row['konten'].toString(),
            dataCoretan: coretan,
          );

          await db.update(
            'draft_annotations',
            {'synced': 1},
            where: 'local_id = ?',
            whereArgs: [localId],
          );
          syncedCount++;
        }
      }

      final refreshed = isDosen
          ? await service.getAnnotationsForDosen(versiId)
          : await service.getAnnotationsForMahasiswa(versiId);
      await saveServerAnnotations(versiId, refreshed);

      return OfflineSyncResult(
        syncedCount: syncedCount,
        newFromOthersCount: newFromOthersCount,
      );
    } catch (e) {
      debugPrint('OfflineAnnotationCache: syncDraftsAndCheckConflicts failed: $e');
      return const OfflineSyncResult(syncedCount: 0, newFromOthersCount: 0);
    }
  }

  AnnotationType _parseType(String? val) {
    switch (val?.toLowerCase()) {
      case 'highlight':
        return AnnotationType.highlight;
      case 'coretan':
        return AnnotationType.coretan;
      default:
        return AnnotationType.komentar;
    }
  }
}
