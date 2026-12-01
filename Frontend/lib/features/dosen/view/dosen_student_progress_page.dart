import 'package:flutter/material.dart';
import 'package:tassist/features/dosen/data/dosen_service.dart';
import 'package:tassist/model/models.dart';
import 'package:tassist/theme/app_theme.dart';
import 'package:tassist/widgets/app_empty_state_widget.dart';
import 'package:tassist/widgets/app_error_widget.dart';
import 'package:tassist/widgets/app_skeleton_loader.dart';
import 'package:tassist/widgets/app_snackbars.dart';
import 'package:tassist/widgets/offline_banner.dart';

class DosenStudentProgressPage extends StatefulWidget {
  final StudentModel student;

  const DosenStudentProgressPage({
    super.key,
    required this.student,
  });

  @override
  State<DosenStudentProgressPage> createState() =>
      _DosenStudentProgressPageState();
}

class _DosenStudentProgressPageState extends State<DosenStudentProgressPage> {
  final DosenService _dosenService = DosenService();

  bool _isLoading = true;
  bool _isSubmitting = false;
  bool _isOfflineMode = false;
  DateTime? _cachedAt;
  String? _errorMessage;

  Map<String, dynamic>? _data;
  List<Map<String, dynamic>> _progressList = [];

  StudentModel get student => widget.student;

  Map<String, dynamic>? get _latestProgress {
    if (_progressList.isEmpty) return null;

    final sorted = [..._progressList];

    sorted.sort((a, b) {
      final aDate = _parseDateTime(a['updated_at']?.toString());
      final bDate = _parseDateTime(b['updated_at']?.toString());

      if (aDate != null && bDate != null) {
        return bDate.compareTo(aDate);
      }

      final aId = int.tryParse(a['progress_id']?.toString() ?? '') ?? 0;
      final bId = int.tryParse(b['progress_id']?.toString() ?? '') ?? 0;

      return bId.compareTo(aId);
    });

    return sorted.first;
  }

  List<Map<String, dynamic>> get _latestChecklist {
    final latest = _latestProgress;
    if (latest == null) return [];

    final raw = latest['checklist'];

    if (raw is List) {
      return raw
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
    }

    return [];
  }

  double get _latestPercentValue {
    final latest = _latestProgress;
    if (latest == null) return 0;

    final raw = double.tryParse(latest['persentase']?.toString() ?? '') ?? 0;
    return raw.clamp(0, 100).toDouble();
  }

  @override
  void initState() {
    super.initState();
    _loadProgress();
  }

  Future<void> _loadProgress() async {
    final bimbinganId = student.bimbinganIdAsInt;

    if (bimbinganId == null) {
      setState(() {
        _isLoading = false;
        _errorMessage = 'ID bimbingan tidak valid.';
      });
      return;
    }

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result =
          await _dosenService.getProgresMahasiswaWithCache(bimbinganId);
      final rootData = result.data['data'];

      final data = rootData is Map<String, dynamic>
          ? rootData
          : <String, dynamic>{};

      final progresRaw = data['progres'];

      final progres = progresRaw is List
          ? progresRaw
              .whereType<Map>()
              .map((item) => Map<String, dynamic>.from(item))
              .toList()
          : <Map<String, dynamic>>[];

      if (!mounted) return;

      setState(() {
        _data = data;
        _progressList = progres;
        _isOfflineMode = result.isFromCache;
        _cachedAt = result.cachedAt;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _errorMessage = e.toString().replaceFirst('Exception: ', '');
        _isLoading = false;
      });
    }
  }

  DateTime? _parseDateTime(String? value) {
    if (value == null || value.trim().isEmpty) return null;

    try {
      return DateTime.parse(value);
    } catch (e) {
      debugPrint('DosenStudentProgressPage: _parseDateTime failed for "$value": $e');
      return null;
    }
  }

  String _formatDateTime(String? value) {
    final date = _parseDateTime(value);
    if (date == null) return '-';

    return '${date.day.toString().padLeft(2, '0')}/'
        '${date.month.toString().padLeft(2, '0')}/'
        '${date.year} '
        '${date.hour.toString().padLeft(2, '0')}:'
        '${date.minute.toString().padLeft(2, '0')}';
  }

  bool _isDone(dynamic raw) {
    if (raw is bool) return raw;
    if (raw is int) return raw == 1;

    final text = raw?.toString().toLowerCase();
    return text == 'true' || text == '1';
  }

  int? _progressId(Map<String, dynamic>? progress) {
    return int.tryParse(progress?['progress_id']?.toString() ?? '');
  }

  int? _checklistId(Map<String, dynamic> checklist) {
    return int.tryParse(checklist['checklist_id']?.toString() ?? '');
  }

  String _studentTitle() {
    final mahasiswaRaw = _data?['mahasiswa'];

    if (mahasiswaRaw is Map) {
      final mahasiswa = Map<String, dynamic>.from(mahasiswaRaw);
      final judul = mahasiswa['judul_ta']?.toString();

      if (judul != null && judul.trim().isNotEmpty) {
        return judul;
      }
    }

    return student.judulTa?.isNotEmpty == true ? student.judulTa! : '-';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.backgroundOf(context),
      body: RefreshIndicator(
        onRefresh: _loadProgress,
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            _buildAppBar(),
            if (_isLoading)
              const SliverToBoxAdapter(
                child: AppSkeletonLoader.card(count: 3),
              )
            else if (_errorMessage != null)
              SliverFillRemaining(
                hasScrollBody: false,
                child: AppErrorWidget(
                  title: 'Failed to load progress',
                  message: _errorMessage ?? '-',
                  onRetry: _loadProgress,
                  retryLabel: 'Try Again',
                ),
              )
            else
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 18, 16, 32),
                  child: Column(
                    children: [
                      if (_isOfflineMode)
                        OfflineBanner(
                          cachedAt: _cachedAt,
                          readOnlyHint:
                              'Pembaruan progres dan checklist membutuhkan koneksi internet.',
                          onRetry: _loadProgress,
                          margin: const EdgeInsets.only(bottom: 14),
                        ),
                      _buildProgressOverview(),
                      const SizedBox(height: 14),
                      _buildActionButtons(),
                      const SizedBox(height: 18),
                      _buildChecklistSection(),
                      const SizedBox(height: 18),
                      _buildHistorySection(),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  SliverAppBar _buildAppBar() {
    final taTitle = _studentTitle();

    return SliverAppBar(
      expandedHeight: taTitle == '-' ? 185 : 220,
      pinned: true,
      backgroundColor: AppTheme.primary,
      leading: IconButton(
        tooltip: 'Kembali',
        icon: const Icon(
          Icons.arrow_back_ios_new_outlined,
          color: Colors.white,
          size: 20,
        ),
        onPressed: () => Navigator.pop(context),
      ),
      flexibleSpace: FlexibleSpaceBar(
        background: Container(
          color: AppTheme.primaryDark,
          child: SafeArea(
            child: Stack(
              children: [
                Positioned(
                  left: 20,
                  right: 20,
                  top: 54,
                  child: const Text(
                    'Progres & Checklist',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 24,
                      fontWeight: FontWeight.w600,
                      letterSpacing: -0.7,
                      height: 1.05,
                    ),
                  ),
                ),

                Positioned(
                  left: 20,
                  right: 20,
                  bottom: 16,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        student.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          height: 1.15,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${student.nim} • ${student.major}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.78),
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          height: 1.2,
                        ),
                      ),

                      if (taTitle != '-') ...[
                        const SizedBox(height: 12),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 8,
                          ),
                          decoration: BoxDecoration(
                            color: AppTheme.glassSurfaceOnDark,
                            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                            border: Border.all(
                              color: AppTheme.glassBorderOnDark,
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                Icons.article_outlined,
                                color: Colors.white.withValues(alpha: 0.85),
                                size: 15,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  taTitle,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    color: Colors.white.withValues(alpha: 0.92),
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w600,
                                    height: 1.2,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildProgressOverview() {
    final latest = _latestProgress;
    final status = latest?['status_progress']?.toString() ?? 'No progress yet';
    final catatan = latest?['catatan']?.toString();
    final updatedAt = latest?['updated_at']?.toString();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: _cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Current Progress',
            style: TextStyle(
              color: AppTheme.textPrimaryOf(context),
              fontSize: 15,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${_latestPercentValue.round()}%',
                style: TextStyle(
                  color: AppTheme.primaryOf(context),
                  fontSize: 42,
                  fontWeight: FontWeight.w600,
                  height: 1,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.only(bottom: 5),
                  child: LinearProgressIndicator(
                    value: _latestPercentValue / 100,
                    minHeight: 10,
                    backgroundColor: AppTheme.cardBorderOf(context),
                    valueColor: AlwaysStoppedAnimation<Color>(
                      AppTheme.primaryOf(context),
                    ),
                    borderRadius: BorderRadius.circular(AppTheme.radiusLg),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _InfoLine(
            icon: Icons.flag_outlined,
            label: 'Status',
            value: status,
          ),
          if (catatan != null && catatan.trim().isNotEmpty) ...[
            const SizedBox(height: 10),
            _InfoLine(
              icon: Icons.notes_outlined,
              label: 'Catatan',
              value: catatan,
            ),
          ],
          if (updatedAt != null) ...[
            const SizedBox(height: 10),
            _InfoLine(
              icon: Icons.update_outlined,
              label: 'Pembaruan Terakhir',
              value: _formatDateTime(updatedAt),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildActionButtons() {
    final disabled = _isSubmitting || _isOfflineMode;
    return Row(
      children: [
        Expanded(
          child: ElevatedButton.icon(
            onPressed: disabled ? null : _showUpdateProgressSheet,
            icon: const Icon(Icons.trending_up_outlined),
            label: const Text('Perbarui Progres'),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: OutlinedButton.icon(
            onPressed: disabled ? null : () => _showChecklistSheet(),
            icon: const Icon(Icons.playlist_add_check_outlined),
            label: const Text('Tambah Checklist'),
            style: OutlinedButton.styleFrom(
              foregroundColor: AppTheme.primaryOf(context),
              side: BorderSide(
                color: disabled
                    ? AppTheme.cardBorderOf(context)
                    : AppTheme.primaryOf(context),
                width: 1.4,
              ),
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildChecklistSection() {
    final checklist = _latestChecklist;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: _cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Checklist Terbaru',
                  style: TextStyle(
                    color: AppTheme.textPrimaryOf(context),
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              Text(
                '${checklist.where((item) => _isDone(item['is_selesai'] ?? item['tgl_selesai'])).length}/${checklist.length}',
                style: TextStyle(
                  color: AppTheme.primaryOf(context),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (_latestProgress == null)
            _emptyMessage(
              icon: Icons.checklist_outlined,
              message: 'Belum ada checklist. Tambahkan checklist untuk membuat target progres awal 0%.',
            )
          else if (checklist.isEmpty)
            _emptyMessage(
              icon: Icons.checklist_outlined,
              message: 'Belum ada item checklist.',
            )
          else
            ...checklist.map(_buildChecklistItem),
        ],
      ),
    );
  }

  Widget _buildChecklistItem(Map<String, dynamic> item) {
    final id = _checklistId(item);
    final title = item['nama_item']?.toString() ?? 'Checklist item';
    final note = item['catatan']?.toString();
    final done = _isDone(item['is_selesai'] ?? item['tgl_selesai']);
    final bobot = double.tryParse(item['bobot']?.toString() ?? '') ?? 1.0;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.fromLTRB(4, 8, 8, 8),
      decoration: BoxDecoration(
        color: AppTheme.surfaceVariantOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.cardBorderOf(context)),
      ),
      child: Row(
        children: [
          Checkbox(
            value: done,
            activeColor: AppTheme.primaryOf(context),
            onChanged: id == null || _isSubmitting || _isOfflineMode
                ? null
                : (value) => _toggleChecklist(item, value == true),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        title,
                        style: TextStyle(
                          color: AppTheme.textPrimaryOf(context),
                          fontSize: 13.5,
                          fontWeight: FontWeight.w600,
                          decoration: done ? TextDecoration.lineThrough : null,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppTheme.primaryGhostOf(context),
                        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                      ),
                      child: Text(
                        'Bobot ${bobot.toStringAsFixed(bobot.truncateToDouble() == bobot ? 0 : 1)}',
                        style: TextStyle(
                          color: AppTheme.primaryOf(context),
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
                if (note != null && note.trim().isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Text(
                    note,
                    style: TextStyle(
                      color: AppTheme.textSecondaryOf(context),
                      fontSize: 12,
                      height: 1.4,
                    ),
                  ),
                ],
              ],
            ),
          ),
          PopupMenuButton<String>(
            enabled: !_isOfflineMode && !_isSubmitting,
            onSelected: (value) {
              if (value == 'edit') {
                _showChecklistSheet(existing: item);
              } else if (value == 'delete') {
                _confirmDeleteChecklist(item);
              }
            },
            itemBuilder: (_) => const [
              PopupMenuItem(
                value: 'edit',
                child: Text('Edit'),
              ),
              PopupMenuItem(
                value: 'delete',
                child: Text('Delete'),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildHistorySection() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: _cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Riwayat Progres',
            style: TextStyle(
              color: AppTheme.textPrimaryOf(context),
              fontSize: 15,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 12),
          if (_progressList.isEmpty)
            _emptyMessage(
              icon: Icons.history_outlined,
              message: 'Belum ada riwayat progres.',
            )
          else
            ..._progressList.map(_buildHistoryItem),
        ],
      ),
    );
  }

  Widget _buildHistoryItem(Map<String, dynamic> item) {
    final percent = double.tryParse(item['persentase']?.toString() ?? '') ?? 0;
    final status = item['status_progress']?.toString() ?? '-';
    final note = item['catatan']?.toString();
    final updatedAt = item['updated_at']?.toString();

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.surfaceVariantOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.cardBorderOf(context)),
      ),
      child: Row(
        children: [
          Container(
            width: 54,
            height: 54,
            decoration: BoxDecoration(
              color: AppTheme.primaryGhostOf(context),
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            ),
            child: Center(
              child: Text(
                '${percent.round()}%',
                style: TextStyle(
                  color: AppTheme.primaryOf(context),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  status,
                  style: TextStyle(
                    color: AppTheme.textPrimaryOf(context),
                    fontWeight: FontWeight.w600,
                    fontSize: 13,
                  ),
                ),
                if (note != null && note.trim().isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Text(
                    note,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: AppTheme.textSecondaryOf(context),
                      fontSize: 12,
                    ),
                  ),
                ],
                const SizedBox(height: 4),
                Text(
                  _formatDateTime(updatedAt),
                  style: TextStyle(
                    color: AppTheme.textMutedOf(context),
                    fontSize: 11,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _showUpdateProgressSheet() async {
    if (_isOfflineMode) return;
    final latest = _latestProgress;

    final percentController = TextEditingController(
      text: latest?['persentase']?.toString() ?? '0',
    );
    final statusController = TextEditingController(
      text: latest?['status_progress']?.toString() ?? '',
    );
    final catatanController = TextEditingController(
      text: latest?['catatan']?.toString() ?? '',
    );
    bool isOverride = _isDone(latest?['is_override']);

    final result = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
      ),
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            return Padding(
              padding: EdgeInsets.fromLTRB(
                18,
                16,
                18,
                MediaQuery.of(context).viewInsets.bottom + 18,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _sheetHandle(),
                    const SizedBox(height: 16),
                    const Text(
                      'Update Progress',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 12),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      value: isOverride,
                      activeThumbColor: AppTheme.primary,
                      title: const Text(
                        'Override Manual Persentase',
                        style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                      ),
                      subtitle: const Text(
                        'Nonaktifkan untuk menghitung otomatis dari bobot checklist',
                        style: TextStyle(fontSize: 12),
                      ),
                      onChanged: (val) => setSheetState(() => isOverride = val),
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: percentController,
                      enabled: isOverride || _latestChecklist.isEmpty,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: isOverride || _latestChecklist.isEmpty
                            ? 'Persentase'
                            : 'Persentase (dihitung otomatis dari checklist)',
                        suffixText: '%',
                        border: const OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: statusController,
                      decoration: const InputDecoration(
                        labelText: 'Status Progress',
                        hintText: 'Contoh: Bab 2 selesai',
                        border: OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: catatanController,
                      maxLines: 3,
                      decoration: InputDecoration(
                        labelText: isOverride
                            ? 'Alasan Override (Wajib diisi)'
                            : 'Catatan',
                        hintText: isOverride
                            ? 'Jelaskan alasan override manual...'
                            : 'Tambahkan catatan untuk mahasiswa...',
                        border: const OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: () => Navigator.pop(context, true),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primary,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                        ),
                        child: const Text('Save Progress'),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );

    if (result != true || !mounted) {
      percentController.dispose();
      statusController.dispose();
      catatanController.dispose();
      return;
    }

    final percent = double.tryParse(percentController.text.trim());
    final status = statusController.text.trim();
    final catatan = catatanController.text.trim();

    percentController.dispose();
    statusController.dispose();
    catatanController.dispose();

    if ((isOverride || _latestChecklist.isEmpty) &&
        (percent == null || percent < 0 || percent > 100)) {
      _showError('Persentase harus berupa angka 0 sampai 100.');
      return;
    }

    if (status.isEmpty) {
      _showError('Status progress wajib diisi.');
      return;
    }

    if (isOverride && catatan.isEmpty) {
      _showError('Alasan pada catatan wajib diisi saat override manual aktif.');
      return;
    }

    await _submitProgress(
      percent: isOverride || _latestChecklist.isEmpty ? percent : null,
      status: status,
      isOverride: isOverride,
      catatan: catatan,
    );
  }

  Future<void> _submitProgress({
    double? percent,
    required String status,
    required bool isOverride,
    required String catatan,
  }) async {
    final bimbinganId = student.bimbinganIdAsInt;

    if (bimbinganId == null) {
      _showError('ID bimbingan tidak valid.');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      await _dosenService.updateProgresTA(
        bimbinganId: bimbinganId,
        persentase: percent,
        statusProgress: status,
        isOverride: isOverride,
        catatan: catatan,
      );

      if (!mounted) return;

      _showSuccess('Progress berhasil diperbarui.');
      await _loadProgress();
    } catch (e) {
      if (!mounted) return;
      _showError(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _showChecklistSheet({
    Map<String, dynamic>? existing,
  }) async {
    if (_isOfflineMode) return;
    final isEdit = existing != null;

    final titleController = TextEditingController(
      text: existing?['nama_item']?.toString() ?? '',
    );
    final bobotController = TextEditingController(
      text: existing?['bobot']?.toString() ?? '1.0',
    );
    final catatanController = TextEditingController(
      text: existing?['catatan']?.toString() ?? '',
    );

    bool done = _isDone(existing?['is_selesai'] ?? existing?['tgl_selesai']);

    final result = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
      ),
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            return Padding(
              padding: EdgeInsets.fromLTRB(
                18,
                16,
                18,
                MediaQuery.of(context).viewInsets.bottom + 18,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  _sheetHandle(),
                  const SizedBox(height: 16),
                  Text(
                    isEdit ? 'Edit Checklist' : 'Add Checklist',
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: titleController,
                    decoration: const InputDecoration(
                      labelText: 'Nama Item',
                      hintText: 'Contoh: Revisi Bab 2',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: bobotController,
                    keyboardType: const TextInputType.numberWithOptions(decimal: true),
                    decoration: const InputDecoration(
                      labelText: 'Bobot (default 1.0)',
                      hintText: 'Contoh: 2.0',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: catatanController,
                    maxLines: 3,
                    decoration: const InputDecoration(
                      labelText: 'Catatan',
                      hintText: 'Tambahkan catatan checklist...',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 8),
                  CheckboxListTile(
                    value: done,
                    onChanged: (value) {
                      setSheetState(() => done = value == true);
                    },
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Tandai selesai'),
                    controlAffinity: ListTileControlAffinity.leading,
                    activeColor: AppTheme.primary,
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () => Navigator.pop(context, true),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primary,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                      child: Text(isEdit ? 'Save Checklist' : 'Add Checklist'),
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );

    if (result != true || !mounted) {
      titleController.dispose();
      bobotController.dispose();
      catatanController.dispose();
      return;
    }

    final title = titleController.text.trim();
    final bobot = double.tryParse(bobotController.text.trim()) ?? 1.0;
    final catatan = catatanController.text.trim();

    titleController.dispose();
    bobotController.dispose();
    catatanController.dispose();

    if (title.isEmpty) {
      _showError('Nama item checklist wajib diisi.');
      return;
    }

    if (bobot < 0.1 || bobot > 100) {
      _showError('Bobot harus antara 0.1 dan 100.');
      return;
    }

    if (isEdit) {
      await _submitEditChecklist(
        existing: existing,
        namaItem: title,
        done: done,
        bobot: bobot,
        catatan: catatan,
      );
    } else {
      await _submitAddChecklist(
        namaItem: title,
        done: done,
        bobot: bobot,
        catatan: catatan,
      );
    }
  }

  Future<int> _ensureProgressIdForChecklist() async {
    final existingProgressId = _progressId(_latestProgress);

    if (existingProgressId != null) {
      return existingProgressId;
    }

    final bimbinganId = student.bimbinganIdAsInt;

    if (bimbinganId == null) {
      throw Exception('ID bimbingan tidak valid.');
    }

    final decoded = await _dosenService.updateProgresTA(
      bimbinganId: bimbinganId,
      persentase: 0,
      statusProgress: 'Target awal bimbingan',
      catatan: 'Progress awal dibuat otomatis untuk checklist target mahasiswa.',
    );

    final rootData = decoded['data'];

    if (rootData is Map<String, dynamic>) {
      final progressId = int.tryParse(rootData['progress_id']?.toString() ?? '');

      if (progressId != null) {
        return progressId;
      }
    }

    if (rootData is Map) {
      final data = Map<String, dynamic>.from(rootData);
      final progressId = int.tryParse(data['progress_id']?.toString() ?? '');

      if (progressId != null) {
        return progressId;
      }
    }

    throw Exception('Gagal membuat progress awal untuk checklist.');
  }

  Future<void> _submitAddChecklist({
    required String namaItem,
    required bool done,
    required double bobot,
    required String catatan,
  }) async {
    setState(() => _isSubmitting = true);

    try {
      final progressId = await _ensureProgressIdForChecklist();

      await _dosenService.tambahChecklistProgress(
        progressId: progressId,
        namaItem: namaItem,
        isSelesai: done,
        bobot: bobot,
        tanggalSelesai: done
            ? DateTime.now().toIso8601String().split('T').first
            : null,
        catatan: catatan,
      );

      if (!mounted) return;

      _showSuccess('Checklist berhasil ditambahkan.');
      await _loadProgress();
    } catch (e) {
      if (!mounted) return;
      _showError(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _submitEditChecklist({
    required Map<String, dynamic> existing,
    required String namaItem,
    required bool done,
    required double bobot,
    required String catatan,
  }) async {
    final id = _checklistId(existing);

    if (id == null) {
      _showError('Checklist ID tidak valid.');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      await _dosenService.updateChecklistProgress(
        checklistId: id,
        namaItem: namaItem,
        isSelesai: done,
        bobot: bobot,
        tanggalSelesai: done
            ? DateTime.now().toIso8601String().split('T').first
            : null,
        catatan: catatan,
      );

      if (!mounted) return;

      _showSuccess('Checklist berhasil diperbarui.');
      await _loadProgress();
    } catch (e) {
      if (!mounted) return;
      _showError(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _toggleChecklist(
    Map<String, dynamic> item,
    bool done,
  ) async {
    if (_isOfflineMode) return;
    final id = _checklistId(item);

    if (id == null) {
      _showError('Checklist ID tidak valid.');
      return;
    }

    final title = item['nama_item']?.toString() ?? '';
    if (title.trim().isEmpty) {
      _showError('Nama item checklist tidak valid.');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      await _dosenService.updateChecklistProgress(
        checklistId: id,
        namaItem: title,
        isSelesai: done,
        bobot: double.tryParse(item['bobot']?.toString() ?? ''),
        tanggalSelesai: done
            ? DateTime.now().toIso8601String().split('T').first
            : null,
        catatan: item['catatan']?.toString(),
      );

      if (!mounted) return;

      _showSuccess(
        done ? 'Checklist ditandai selesai.' : 'Checklist ditandai belum selesai.',
      );

      await _loadProgress();
    } catch (e) {
      if (!mounted) return;
      _showError(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _confirmDeleteChecklist(Map<String, dynamic> item) async {
    if (_isOfflineMode) return;
    final id = _checklistId(item);

    if (id == null) {
      _showError('Checklist ID tidak valid.');
      return;
    }

    final title = item['nama_item']?.toString() ?? 'checklist ini';

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: const Text('Delete Checklist?'),
          content: Text('Hapus item "$title"?'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(context, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.redAccent,
                foregroundColor: Colors.white,
              ),
              child: const Text('Delete'),
            ),
          ],
        );
      },
    );

    if (confirmed != true || !mounted) return;

    setState(() => _isSubmitting = true);

    try {
      await _dosenService.hapusChecklistProgress(id);

      if (!mounted) return;

      _showSuccess('Checklist berhasil dihapus.');
      await _loadProgress();
    } catch (e) {
      if (!mounted) return;
      _showError(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Widget _sheetHandle() {
    return Container(
      width: 42,
      height: 4,
      decoration: BoxDecoration(
        color: AppTheme.cardBorderOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      ),
    );
  }

  Widget _emptyMessage({
    required IconData icon,
    required String message,
  }) {
    return AppEmptyStateWidget(
      icon: icon,
      title: message,
      compact: true,
    );
  }

  BoxDecoration _cardDecoration() {
    return BoxDecoration(
      color: AppTheme.surfaceOf(context),
      borderRadius: BorderRadius.circular(AppTheme.radiusLg),
      border: Border.all(color: AppTheme.cardBorderOf(context)),
      boxShadow: AppTheme.cardShadowOf(context),
    );
  }

  void _showSuccess(String message) {
    AppSnackBars.success(context, message);
  }

  void _showError(String message) {
    AppSnackBars.error(context, message);
  }
}

class _InfoLine extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _InfoLine({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, color: AppTheme.primaryOf(context), size: 18),
        const SizedBox(width: 8),
        Text(
          '$label: ',
          style: TextStyle(
            color: AppTheme.textSecondaryOf(context),
            fontWeight: FontWeight.w600,
            fontSize: 12,
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: TextStyle(
              color: AppTheme.textPrimaryOf(context),
              fontWeight: FontWeight.w600,
              fontSize: 12,
              height: 1.4,
            ),
          ),
        ),
      ],
    );
  }
}