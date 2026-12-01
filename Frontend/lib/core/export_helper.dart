import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';
import 'package:tassist/widgets/app_snackbars.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api_client.dart';
import 'export_web_helper.dart';

/// Downloads supervision history exports (`GET /{role}/bimbingan/{id}/export?format=pdf|excel`)
/// with the active Sanctum bearer token (T-41 / F-DOC-07 / T-92).
class ExportHelper {
  static Future<void> exportBimbinganHistory(
    BuildContext context, {
    required String rolePrefix, // 'mahasiswa' or 'dosen'
    required int bimbinganId,
    required String format, // 'pdf' or 'excel'
  }) async {
    final token = await ApiClient.instance.tokenStore.read();
    if (token == null || token.isEmpty) {
      if (context.mounted) {
        AppSnackBars.error(context, 'Sesi login tidak ditemukan.');
      }
      return;
    }

    final url =
        '${ApiClient.instance.baseUrl}/$rolePrefix/bimbingan/$bimbinganId/export?format=$format';

    try {
      final response = await http
          .get(
            Uri.parse(url),
            headers: {'Authorization': 'Bearer $token'},
          )
          .timeout(const Duration(seconds: 30));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw Exception('Gagal mengekspor (${response.statusCode})');
      }

      final ext = format == 'pdf' ? 'pdf' : 'xlsx';
      final filename = 'riwayat_bimbingan_$bimbinganId.$ext';

      if (kIsWeb) {
        final mimeType = format == 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        triggerWebDownload(response.bodyBytes, filename, mimeType);
        if (context.mounted) {
          AppSnackBars.success(context, 'Mengunduh $filename...');
        }
        return;
      }

      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/$filename');
      await file.writeAsBytes(response.bodyBytes, flush: true);

      if (context.mounted) {
        AppSnackBars.success(
          context,
          'File ekspor tersimpan: ${file.path}',
        );
      }

      final uri = Uri.file(file.path);
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      }
    } catch (e) {
      if (context.mounted) {
        AppSnackBars.error(context, 'Gagal mengekspor riwayat: $e');
      }
    }
  }
}
