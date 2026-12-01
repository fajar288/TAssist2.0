import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

/// Banner indicating the screen is displaying locally cached data while
/// offline (T-67). Uses [AppTheme] warning tokens and adapts to dark mode.
class OfflineBanner extends StatelessWidget {
  const OfflineBanner({
    super.key,
    this.cachedAt,
    this.message = 'Mode offline - menampilkan data tersimpan.',
    this.readOnlyHint = 'Perubahan data membutuhkan koneksi internet.',
    this.onRetry,
    this.margin = EdgeInsets.zero,
  });

  final DateTime? cachedAt;
  final String message;
  final String? readOnlyHint;
  final VoidCallback? onRetry;
  final EdgeInsetsGeometry margin;

  static String formatSyncTime(DateTime dt) {
    final local = dt.toLocal();
    final now = DateTime.now();
    final hh = local.hour.toString().padLeft(2, '0');
    final mm = local.minute.toString().padLeft(2, '0');

    final isToday = local.year == now.year &&
        local.month == now.month &&
        local.day == now.day;
    if (isToday) {
      return 'Hari ini, $hh:$mm';
    }

    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    return '${local.day} ${months[local.month - 1]} ${local.year}, $hh:$mm';
  }

  @override
  Widget build(BuildContext context) {
    final bg = AppTheme.warningBgOf(context);
    final border = AppTheme.warningBorderOf(context);
    final textPrimary = AppTheme.textPrimaryOf(context);
    final textSecondary = AppTheme.textSecondaryOf(context);
    final accent = AppTheme.isDark(context)
        ? AppTheme.accentGoldOnDark
        : AppTheme.warning;

    final syncText = cachedAt != null
        ? 'Terakhir sinkron: ${formatSyncTime(cachedAt!)}'
        : null;

    return Container(
      width: double.infinity,
      margin: margin,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: border),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 1),
            child: Icon(
              Icons.cloud_off_outlined,
              color: accent,
              size: 18,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  message,
                  style: TextStyle(
                    color: textPrimary,
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    height: 1.3,
                  ),
                ),
                if (syncText != null) ...[
                  const SizedBox(height: 2),
                  Text(
                    syncText,
                    style: TextStyle(
                      color: textSecondary,
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
                if (readOnlyHint != null && readOnlyHint!.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    readOnlyHint!,
                    style: TextStyle(
                      color: textSecondary,
                      fontSize: 11,
                      height: 1.3,
                    ),
                  ),
                ],
              ],
            ),
          ),
          if (onRetry != null)
            IconButton(
              tooltip: 'Coba muat ulang',
              onPressed: onRetry,
              icon: Icon(
                Icons.refresh_outlined,
                color: accent,
                size: 20,
              ),
              constraints: const BoxConstraints(minWidth: 36, minHeight: 36),
              padding: EdgeInsets.zero,
            ),
        ],
      ),
    );
  }
}
