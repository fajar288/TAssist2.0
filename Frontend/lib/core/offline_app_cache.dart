import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:sqflite/sqflite.dart';

/// Immutable cached entry returned by [OfflineAppCache.read].
class OfflineCacheEntry {
  const OfflineCacheEntry({
    required this.payload,
    required this.cachedAt,
  });

  final Object? payload;
  final DateTime cachedAt;
}

/// Storage backend abstraction so [OfflineAppCache] can use SQLite in
/// production and an in-memory store in unit/widget tests.
abstract class OfflineCacheBackend {
  Future<OfflineCacheEntry?> read(String scopedKey);
  Future<void> write(String scopedKey, String userId, String payloadJson, String cachedAtIso);
  Future<void> deleteByUser(String userId);
  Future<void> clearAll();
}

/// In-memory [OfflineCacheBackend] for tests and unsupported platforms.
class InMemoryOfflineCacheBackend implements OfflineCacheBackend {
  final Map<String, ({String userId, String payloadJson, String cachedAt})> _store = {};

  @override
  Future<OfflineCacheEntry?> read(String scopedKey) async {
    final row = _store[scopedKey];
    if (row == null) return null;
    try {
      final decoded = jsonDecode(row.payloadJson);
      final cachedAt = DateTime.tryParse(row.cachedAt) ?? DateTime.now();
      return OfflineCacheEntry(payload: decoded, cachedAt: cachedAt);
    } catch (_) {
      return null;
    }
  }

  @override
  Future<void> write(
    String scopedKey,
    String userId,
    String payloadJson,
    String cachedAtIso,
  ) async {
    _store[scopedKey] = (
      userId: userId,
      payloadJson: payloadJson,
      cachedAt: cachedAtIso,
    );
  }

  @override
  Future<void> deleteByUser(String userId) async {
    _store.removeWhere((_, v) => v.userId == userId);
  }

  @override
  Future<void> clearAll() async {
    _store.clear();
  }
}

/// SQLite-backed implementation using `sqflite`, guarded for Web and
/// unsupported desktop platforms so reads/writes never crash the app.
class SqfliteOfflineCacheBackend implements OfflineCacheBackend {
  Database? _db;
  bool _unavailable = false;

  Future<Database?> _getDb() async {
    if (kIsWeb || _unavailable) return null;
    if (_db != null) return _db;

    try {
      final dbRoot = await getDatabasesPath();
      final dbPath = '$dbRoot/tassist_app_cache.db';

      _db = await openDatabase(
        dbPath,
        version: 1,
        onCreate: (db, version) async {
          await db.execute('''
            CREATE TABLE app_cache (
              cache_key TEXT PRIMARY KEY,
              user_id TEXT NOT NULL,
              payload_json TEXT NOT NULL,
              cached_at TEXT NOT NULL
            )
          ''');
          await db.execute(
            'CREATE INDEX idx_app_cache_user_id ON app_cache (user_id)',
          );
        },
      );
      return _db;
    } catch (e) {
      debugPrint('SqfliteOfflineCacheBackend: database unavailable: $e');
      _unavailable = true;
      return null;
    }
  }

  @override
  Future<OfflineCacheEntry?> read(String scopedKey) async {
    try {
      final db = await _getDb();
      if (db == null) return null;

      final rows = await db.query(
        'app_cache',
        where: 'cache_key = ?',
        whereArgs: [scopedKey],
        limit: 1,
      );
      if (rows.isEmpty) return null;

      final rawJson = rows.first['payload_json']?.toString();
      if (rawJson == null || rawJson.isEmpty) return null;

      final decoded = jsonDecode(rawJson);
      final cachedAt =
          DateTime.tryParse(rows.first['cached_at']?.toString() ?? '') ??
              DateTime.now();

      return OfflineCacheEntry(payload: decoded, cachedAt: cachedAt);
    } catch (e) {
      debugPrint('SqfliteOfflineCacheBackend: read($scopedKey) failed: $e');
      return null;
    }
  }

  @override
  Future<void> write(
    String scopedKey,
    String userId,
    String payloadJson,
    String cachedAtIso,
  ) async {
    try {
      final db = await _getDb();
      if (db == null) return;

      await db.insert(
        'app_cache',
        {
          'cache_key': scopedKey,
          'user_id': userId,
          'payload_json': payloadJson,
          'cached_at': cachedAtIso,
        },
        conflictAlgorithm: ConflictAlgorithm.replace,
      );
    } catch (e) {
      debugPrint('SqfliteOfflineCacheBackend: write($scopedKey) failed: $e');
    }
  }

  @override
  Future<void> deleteByUser(String userId) async {
    try {
      final db = await _getDb();
      if (db == null) return;

      await db.delete(
        'app_cache',
        where: 'user_id = ?',
        whereArgs: [userId],
      );
    } catch (e) {
      debugPrint('SqfliteOfflineCacheBackend: deleteByUser($userId) failed: $e');
    }
  }

  @override
  Future<void> clearAll() async {
    try {
      final db = await _getDb();
      if (db == null) return;

      await db.delete('app_cache');
    } catch (e) {
      debugPrint('SqfliteOfflineCacheBackend: clearAll failed: $e');
    }
  }
}

/// T-67: User-scoped local cache for schedules, progress, notifications, and
/// dashboard summaries so read-only views remain accessible while offline.
class OfflineAppCache {
  OfflineAppCache({
    OfflineCacheBackend? backend,
    Future<String?> Function()? userIdProvider,
    FlutterSecureStorage? storage,
  })  : _backend = backend ?? SqfliteOfflineCacheBackend(),
        _userIdProvider = userIdProvider,
        _storage = storage ?? const FlutterSecureStorage();

  static OfflineAppCache instance = OfflineAppCache();

  OfflineCacheBackend _backend;
  final Future<String?> Function()? _userIdProvider;
  final FlutterSecureStorage _storage;

  @visibleForTesting
  void setBackendForTesting(OfflineCacheBackend backend) {
    _backend = backend;
  }

  Future<String> _resolveUserId(String? overrideUserId) async {
    if (overrideUserId != null && overrideUserId.trim().isNotEmpty) {
      return overrideUserId.trim();
    }

    if (_userIdProvider != null) {
      try {
        final provided = await _userIdProvider();
        if (provided != null && provided.trim().isNotEmpty) {
          return provided.trim();
        }
      } catch (e) {
        debugPrint('OfflineAppCache: userIdProvider failed: $e');
      }
    }

    try {
      final stored = await _storage.read(key: 'user_id');
      if (stored != null && stored.trim().isNotEmpty) {
        return stored.trim();
      }
    } catch (e) {
      debugPrint('OfflineAppCache: reading user_id from storage failed: $e');
    }

    return 'anonymous';
  }

  String _scopedKey(String userId, String key) => '$userId::$key';

  /// Stores a JSON-serializable [payload] under [key] scoped to the active user.
  Future<void> write(String key, Object? payload, {String? userId}) async {
    try {
      final uid = await _resolveUserId(userId);
      final encoded = jsonEncode(payload);
      final nowIso = DateTime.now().toIso8601String();
      await _backend.write(_scopedKey(uid, key), uid, encoded, nowIso);
    } catch (e) {
      debugPrint('OfflineAppCache: write($key) failed: $e');
    }
  }

  /// Reads the cached entry for [key] scoped to the active user, or `null`.
  Future<OfflineCacheEntry?> read(String key, {String? userId}) async {
    try {
      final uid = await _resolveUserId(userId);
      return await _backend.read(_scopedKey(uid, key));
    } catch (e) {
      debugPrint('OfflineAppCache: read($key) failed: $e');
      return null;
    }
  }

  /// Clears cached entries for [userId].
  Future<void> clearForUser(String userId) async {
    await _backend.deleteByUser(userId);
  }

  /// Clears all cached entries across users (called on logout / session expiry).
  Future<void> clearAll() async {
    await _backend.clearAll();
  }
}
