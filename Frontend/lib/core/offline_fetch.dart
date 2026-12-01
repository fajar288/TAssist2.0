import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import 'api_client.dart';
import 'offline_app_cache.dart';

/// Wraps a fetched value with metadata indicating whether it was served from
/// the local offline cache and when it was last synced.
class CachedResult<T> {
  const CachedResult({
    required this.data,
    required this.isFromCache,
    this.cachedAt,
  });

  final T data;
  final bool isFromCache;
  final DateTime? cachedAt;
}

/// Returns `true` when [error] represents a network/connectivity failure rather
/// than an HTTP business error (4xx/5xx) or expired session.
bool isOfflineError(Object error) {
  if (error is SessionExpiredException) return false;
  if (error is ApiException) {
    return error.statusCode == null;
  }
  return error is SocketException ||
      error is TimeoutException ||
      error is http.ClientException;
}

/// Executes [remote] and persists its serialized JSON into [OfflineAppCache].
/// When [remote] fails with a connectivity error ([isOfflineError]), falls back
/// to the cached payload if one exists.
Future<CachedResult<T>> fetchWithCache<T>({
  required String key,
  required Future<T> Function() remote,
  required Object? Function(T data) toJson,
  required T Function(Object? json) fromJson,
  OfflineAppCache? cache,
  String? userId,
}) async {
  final targetCache = cache ?? OfflineAppCache.instance;

  try {
    final fresh = await remote();
    await targetCache.write(key, toJson(fresh), userId: userId);
    return CachedResult<T>(
      data: fresh,
      isFromCache: false,
      cachedAt: DateTime.now(),
    );
  } catch (error) {
    if (!isOfflineError(error)) rethrow;

    final entry = await targetCache.read(key, userId: userId);
    if (entry == null) rethrow;

    try {
      final decoded = fromJson(entry.payload);
      return CachedResult<T>(
        data: decoded,
        isFromCache: true,
        cachedAt: entry.cachedAt,
      );
    } catch (decodeError) {
      debugPrint('fetchWithCache($key): failed to decode cache: $decodeError');
      rethrow;
    }
  }
}

/// Returns the most recent timestamp among [dates], or `null` if all are null.
DateTime? latestCachedAt(Iterable<DateTime?> dates) {
  DateTime? latest;
  for (final d in dates) {
    if (d == null) continue;
    if (latest == null || d.isAfter(latest)) {
      latest = d;
    }
  }
  return latest;
}
