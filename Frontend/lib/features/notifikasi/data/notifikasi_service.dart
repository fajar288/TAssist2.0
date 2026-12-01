import '../../../core/api_client.dart';
import '../../../core/offline_app_cache.dart';
import '../../../core/offline_fetch.dart';

class NotifikasiService {
  NotifikasiService({
    ApiClient? client,
    OfflineAppCache? offlineCache,
  })  : _client = client ?? ApiClient.instance,
        _offlineCache = offlineCache ?? OfflineAppCache.instance;

  final ApiClient _client;
  final OfflineAppCache _offlineCache;

  List<Map<String, dynamic>> extractNotifikasiList(Map<String, dynamic> decoded) {
    final rootData = decoded['data'];

    if (rootData is Map<String, dynamic>) {
      final notifikasiRaw = rootData['notifikasi'];

      if (notifikasiRaw is Map<String, dynamic> && notifikasiRaw['data'] is List) {
        return (notifikasiRaw['data'] as List)
            .whereType<Map>()
            .map((item) => Map<String, dynamic>.from(item))
            .toList();
      }

      if (notifikasiRaw is List) {
        return notifikasiRaw
            .whereType<Map>()
            .map((item) => Map<String, dynamic>.from(item))
            .toList();
      }
    }

    return [];
  }

  int extractUnreadCount(Map<String, dynamic> decoded) {
    final rootData = decoded['data'];

    if (rootData is Map<String, dynamic>) {
      final unreadCount = rootData['unread_count'];

      if (unreadCount is int) return unreadCount;
      return int.tryParse(unreadCount?.toString() ?? '') ?? 0;
    }

    return 0;
  }

  Future<Map<String, dynamic>> getNotifikasi({
    bool unreadOnly = false,
    int perPage = 30,
  }) {
    return _client.get(
      '/notifikasi',
      query: {
        'unread_only': unreadOnly ? 1 : null,
        'per_page': perPage,
      },
    );
  }

  Future<CachedResult<Map<String, dynamic>>> getNotifikasiWithCache({
    bool unreadOnly = false,
    int perPage = 30,
  }) async {
    try {
      final decoded = await getNotifikasi(
        unreadOnly: unreadOnly,
        perPage: perPage,
      );

      final unreadCount = extractUnreadCount(decoded);
      await _offlineCache.write('notifikasi_unread_count', unreadCount);

      if (!unreadOnly) {
        await _offlineCache.write('notifikasi_list', decoded);
      }

      return CachedResult<Map<String, dynamic>>(
        data: decoded,
        isFromCache: false,
        cachedAt: DateTime.now(),
      );
    } catch (error) {
      if (!isOfflineError(error)) rethrow;

      final entry = await _offlineCache.read('notifikasi_list');
      if (entry == null || entry.payload is! Map) rethrow;

      final cachedDecoded = Map<String, dynamic>.from(entry.payload as Map);
      if (!unreadOnly) {
        return CachedResult<Map<String, dynamic>>(
          data: cachedDecoded,
          isFromCache: true,
          cachedAt: entry.cachedAt,
        );
      }

      final allItems = extractNotifikasiList(cachedDecoded);
      final unreadItems =
          allItems.where((item) => item['is_read'] != true).toList();
      final filteredPayload = <String, dynamic>{
        'success': true,
        'data': {
          'notifikasi': unreadItems,
          'unread_count': extractUnreadCount(cachedDecoded),
        },
      };

      return CachedResult<Map<String, dynamic>>(
        data: filteredPayload,
        isFromCache: true,
        cachedAt: entry.cachedAt,
      );
    }
  }

  Future<List<Map<String, dynamic>>> getNotifikasiList({
    bool unreadOnly = false,
    int perPage = 30,
  }) async {
    final decoded = await getNotifikasi(
      unreadOnly: unreadOnly,
      perPage: perPage,
    );

    return extractNotifikasiList(decoded);
  }

  Future<int> getUnreadCount() async {
    final result = await getUnreadCountWithCache();
    return result.data;
  }

  Future<CachedResult<int>> getUnreadCountWithCache() async {
    try {
      final decoded = await getNotifikasi(perPage: 1);
      final count = extractUnreadCount(decoded);
      await _offlineCache.write('notifikasi_unread_count', count);
      return CachedResult<int>(
        data: count,
        isFromCache: false,
        cachedAt: DateTime.now(),
      );
    } catch (error) {
      if (!isOfflineError(error)) rethrow;

      final countEntry = await _offlineCache.read('notifikasi_unread_count');
      if (countEntry != null && countEntry.payload is num) {
        return CachedResult<int>(
          data: (countEntry.payload as num).toInt(),
          isFromCache: true,
          cachedAt: countEntry.cachedAt,
        );
      }

      final listEntry = await _offlineCache.read('notifikasi_list');
      if (listEntry != null && listEntry.payload is Map) {
        final count = extractUnreadCount(
          Map<String, dynamic>.from(listEntry.payload as Map),
        );
        return CachedResult<int>(
          data: count,
          isFromCache: true,
          cachedAt: listEntry.cachedAt,
        );
      }

      rethrow;
    }
  }

  Future<Map<String, dynamic>> markAsRead(int notifikasiId) {
    return _client.put('/notifikasi/$notifikasiId/read');
  }

  Future<Map<String, dynamic>> markAllAsRead() {
    return _client.put('/notifikasi/read-all');
  }
}
