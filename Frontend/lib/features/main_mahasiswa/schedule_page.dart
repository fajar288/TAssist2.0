import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';

import 'package:tassist/core/offline_fetch.dart';
import 'package:tassist/features/main_mahasiswa/data/mahasiswa_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/app_empty_state_widget.dart';
import '../../widgets/app_error_widget.dart';
import '../../widgets/app_skeleton_loader.dart';
import '../../widgets/app_snackbars.dart';
import '../../widgets/offline_banner.dart';

class SchedulePage extends StatefulWidget {
  const SchedulePage({super.key});

  @override
  State<SchedulePage> createState() => _SchedulePageState();
}

enum ScheduleState { initial, expanded }

class _SchedulePageState extends State<SchedulePage> {
  final MahasiswaService _mahasiswaService = MahasiswaService();
  final TextEditingController _descriptionController = TextEditingController();

  late final FixedExtentScrollController _startHourController;
  late final FixedExtentScrollController _startMinuteController;
  late final FixedExtentScrollController _endHourController;
  late final FixedExtentScrollController _endMinuteController;

  ScheduleState _currentState = ScheduleState.initial;

  bool _isLoading = true;
  bool _isSubmitting = false;
  bool _isOfflineMode = false;
  DateTime? _cachedAt;
  String? _errorMessage;

  Map<String, dynamic>? _activeBimbingan;
  List<Map<String, dynamic>> _scheduleList = [];
  List<Map<String, dynamic>> _weeklyAvailability = [];
  List<Map<String, dynamic>> _exceptionAvailability = [];
  List<Map<String, dynamic>>? _effectiveSlotsForDate;

  DateTime? _selectedDate;

  int _startHour = 9;
  int _startMinute = 0;
  int _endHour = 10;
  int _endMinute = 0;

  String _selectedMode = 'online';

  @override
  void initState() {
    super.initState();

    _startHourController = FixedExtentScrollController(initialItem: _startHour);
    _startMinuteController =
        FixedExtentScrollController(initialItem: _startMinute);
    _endHourController = FixedExtentScrollController(initialItem: _endHour);
    _endMinuteController =
        FixedExtentScrollController(initialItem: _endMinute);

    _loadScheduleData();
  }

  @override
  void dispose() {
    _descriptionController.dispose();

    _startHourController.dispose();
    _startMinuteController.dispose();
    _endHourController.dispose();
    _endMinuteController.dispose();

    super.dispose();
  }

  Future<void> _loadScheduleData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final activeBimbinganResult =
          await _mahasiswaService.getActiveBimbinganWithCache();
      final schedulesResult =
          await _mahasiswaService.getJadwalWithCache(perPage: 30);

      List<Map<String, dynamic>> weeklyAvail = [];
      List<Map<String, dynamic>> exceptionAvail = [];
      CachedResult<Map<String, dynamic>>? availResult;
      final dosenRaw = activeBimbinganResult.data?['dosen'];
      final dosenId = dosenRaw is Map
          ? int.tryParse(dosenRaw['dosen_id']?.toString() ?? '')
          : null;
      if (dosenId != null) {
        try {
          availResult =
              await _mahasiswaService.getDosenKetersediaanWithCache(dosenId);
          final avail = availResult.data;
          final rawW = avail['mingguan'];
          final rawK = avail['khusus'];
          if (rawW is List) {
            weeklyAvail = rawW.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
          }
          if (rawK is List) {
            exceptionAvail = rawK.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
          }
        } catch (e) {
          debugPrint('SchedulePage: getDosenKetersediaan failed: $e');
        }
      }

      final isOffline = activeBimbinganResult.isFromCache ||
          schedulesResult.isFromCache ||
          (availResult?.isFromCache ?? false);
      final syncAt = latestCachedAt([
        if (activeBimbinganResult.isFromCache) activeBimbinganResult.cachedAt,
        if (schedulesResult.isFromCache) schedulesResult.cachedAt,
        if (availResult?.isFromCache == true) availResult?.cachedAt,
      ]);

      if (!mounted) return;

      setState(() {
        _activeBimbingan = activeBimbinganResult.data;
        _scheduleList = schedulesResult.data;
        _weeklyAvailability = weeklyAvail;
        _exceptionAvailability = exceptionAvail;
        _isOfflineMode = isOffline;
        _cachedAt = syncAt;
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

  Map<String, dynamic>? get _advisor {
    final bimbingan = _activeBimbingan;
    if (bimbingan == null) return null;

    final dosen = bimbingan['dosen'];

    if (dosen is Map<String, dynamic>) return dosen;
    if (dosen is Map) return Map<String, dynamic>.from(dosen);

    return null;
  }

  int? get _activeBimbinganId {
    return int.tryParse(_activeBimbingan?['bimbingan_id']?.toString() ?? '');
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();

    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate ?? now,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: DateTime(now.year + 3),
    );

    if (picked == null) return;

    setState(() {
      _selectedDate = picked;
      _effectiveSlotsForDate = null;
    });

    final dosenId = int.tryParse(_advisor?['dosen_id']?.toString() ?? '');
    if (dosenId != null) {
      try {
        final avail = await _mahasiswaService.getDosenKetersediaan(
          dosenId,
          tanggal: _formatDateForApi(picked),
        );
        final rawEffective = avail['slot_efektif'];
        if (mounted && rawEffective is List) {
          setState(() {
            _effectiveSlotsForDate = rawEffective
                .whereType<Map>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList();
          });
        }
      } catch (e) {
        debugPrint('SchedulePage: getDosenKetersediaan(tanggal) failed: $e');
      }
    }
  }

  bool get _hasPublishedAvailability =>
      _weeklyAvailability.isNotEmpty || _exceptionAvailability.isNotEmpty;

  bool get _isOutsidePublishedAvailability {
    if (!_hasPublishedAvailability || _selectedDate == null) return false;
    final slots = _effectiveSlotsForDate;
    if (slots == null) return false;
    if (slots.isEmpty) return true;

    final startStr = _formatTimeForApi(_startHour, _startMinute);
    final endStr = _formatTimeForApi(_endHour, _endMinute);
    if (startStr.compareTo(endStr) >= 0) return false;

    for (final s in slots) {
      final sStart = s['waktu_mulai']?.toString() ?? '';
      final sEnd = s['waktu_selesai']?.toString() ?? '';
      if (startStr.compareTo(sStart) >= 0 && endStr.compareTo(sEnd) <= 0) {
        return false;
      }
    }
    return true;
  }

  Future<void> _submitSchedule() async {
    if (_isOfflineMode) {
      AppSnackBars.info(
        context,
        'Mode offline: pengajuan jadwal membutuhkan koneksi internet.',
      );
      return;
    }

    final bimbinganId = _activeBimbinganId;

    if (bimbinganId == null) {
      AppSnackBars.error(
        context,
        'Bimbingan aktif tidak ditemukan. Silakan refresh halaman.',
      );
      return;
    }

    if (_selectedDate == null) {
      AppSnackBars.error(context, 'Tanggal wajib dipilih.');
      return;
    }

    final startMinutes = (_startHour * 60) + _startMinute;
    final endMinutes = (_endHour * 60) + _endMinute;

    if (endMinutes <= startMinutes) {
      AppSnackBars.error(context, 'Waktu selesai harus setelah waktu mulai.');
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      await _mahasiswaService.ajukanJadwal(
        bimbinganId: bimbinganId,
        tanggal: _formatDateForApi(_selectedDate!),
        waktuMulai: _formatTimeForApi(_startHour, _startMinute),
        waktuSelesai: _formatTimeForApi(_endHour, _endMinute),
        mode: _selectedMode,
        catatan: _descriptionController.text,
      );

      if (!mounted) return;

      AppSnackBars.success(context, 'Jadwal bimbingan berhasil diajukan.');

      setState(() {
        _currentState = ScheduleState.initial;
        _selectedDate = null;
        _selectedMode = 'online';
        _descriptionController.clear();
      });

      await _loadScheduleData();
    } catch (e) {
      if (!mounted) return;

      AppSnackBars.error(context, e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (!mounted) return;

      setState(() {
        _isSubmitting = false;
      });
    }
  }

  String _formatDateForApi(DateTime date) {
    final year = date.year.toString().padLeft(4, '0');
    final month = date.month.toString().padLeft(2, '0');
    final day = date.day.toString().padLeft(2, '0');

    return '$year-$month-$day';
  }

  String _formatTimeForApi(int hour, int minute) {
    return '${hour.toString().padLeft(2, '0')}:${minute.toString().padLeft(2, '0')}';
  }

  DateTime? _parseDate(String? value) {
    if (value == null || value.trim().isEmpty) return null;

    try {
      return DateTime.parse(value);
    } catch (e) {
      debugPrint('SchedulePage: _parseDate failed for "$value": $e');
      return null;
    }
  }

  String _formatDisplayDate(String? value) {
    final date = _parseDate(value);

    if (date == null) return '-';

    return '${date.day}/${date.month}/${date.year}';
  }

  String _formatDisplayTime(String? value) {
    if (value == null || value.trim().isEmpty) return '-';

    final parts = value.split(':');

    if (parts.length < 2) return value;

    return '${parts[0].padLeft(2, '0')}:${parts[1].padLeft(2, '0')}';
  }

  String _formatStatus(String? status) {
    switch (status?.toLowerCase()) {
      case 'menunggu':
        return 'Pending';
      case 'dikonfirmasi':
        return 'Confirmed';
      case 'ditolak':
        return 'Rejected';
      default:
        return status ?? '-';
    }
  }

  Color _statusColor(String? status) {
    switch (status?.toLowerCase()) {
      case 'menunggu':
        return AppTheme.pending;
      case 'dikonfirmasi':
        return AppTheme.accepted;
      case 'ditolak':
        return AppTheme.declined;
      default:
        return AppTheme.textMutedOf(context);
    }
  }

  String _initials(String name) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty)
        .toList();

    if (parts.isEmpty) return '?';

    if (parts.length == 1) {
      return parts.first.substring(0, 1).toUpperCase();
    }

    return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final bg = AppTheme.backgroundOf(context);

    if (_isLoading) {
      return Scaffold(
        backgroundColor: bg,
        body: const SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.only(top: 16),
            child: AppSkeletonLoader.list(count: 4),
          ),
        ),
      );
    }

    if (_errorMessage != null) {
      return _buildErrorPage();
    }

    return GestureDetector(
      onTap: () {
        if (_currentState == ScheduleState.expanded) {
          setState(() => _currentState = ScheduleState.initial);
        }
      },
      child: Scaffold(
        backgroundColor: bg,
        body: RefreshIndicator(
          onRefresh: _loadScheduleData,
          child: SafeArea(
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(
                parent: BouncingScrollPhysics(),
              ),
              padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildHeader(),
                  if (_isOfflineMode)
                    OfflineBanner(
                      cachedAt: _cachedAt,
                      readOnlyHint: 'Pengajuan jadwal membutuhkan koneksi internet.',
                      onRetry: _loadScheduleData,
                      margin: const EdgeInsets.only(top: 16),
                    ),
                  const SizedBox(height: 30),
                  AnimatedSize(
                    duration: const Duration(milliseconds: 300),
                    curve: Curves.easeInOut,
                    child: _buildMainContent(),
                  ),
                  const SizedBox(height: 24),
                  _buildScheduleList(),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildErrorPage() {
    return Scaffold(
      backgroundColor: AppTheme.backgroundOf(context),
      body: AppErrorWidget(
        title: 'Failed to load schedule page',
        message: _errorMessage ?? '-',
        retryLabel: 'Try Again',
        onRetry: _loadScheduleData,
      ),
    );
  }

  Widget _buildAvailabilityHintCard() {
    final slotsToShow = _selectedDate != null && _effectiveSlotsForDate != null
        ? _effectiveSlotsForDate!
        : _weeklyAvailability.where((s) => s['is_available'] != false).toList();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.primaryGhostOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.infoBorderOf(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _selectedDate != null
                ? 'Ketersediaan Dosen pada ${_formatDateForApi(_selectedDate!)}:'
                : 'Slot Ketersediaan Rutin Dosen:',
            style: TextStyle(
              color: AppTheme.primaryOf(context),
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 6),
          if (slotsToShow.isEmpty)
            Text(
              'Tidak ada slot tersedia pada tanggal ini.',
              style: TextStyle(color: AppTheme.textSecondaryOf(context), fontSize: 12),
            )
          else
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: slotsToShow.map((s) {
                final day = s['hari']?.toString() ?? s['tanggal']?.toString() ?? '';
                final range = '${s['waktu_mulai']} - ${s['waktu_selesai']}';
                return Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppTheme.surfaceOf(context),
                    borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                    border: Border.all(color: AppTheme.infoBorderOf(context)),
                  ),
                  child: Text(
                    _selectedDate != null ? range : '$day $range',
                    style: TextStyle(
                      color: AppTheme.primaryOf(context),
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                );
              }).toList(),
            ),
        ],
      ),
    );
  }

  Widget _buildHeader() {
    final advisorName = _advisor?['nama']?.toString() ?? 'lecturer';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Let's Schedule Your Meet!",
          style: TextStyle(
            fontSize: 24,
            fontWeight: FontWeight.w600,
            color: AppTheme.textPrimaryOf(context),
          ),
        ),
        Text(
          'with Mr. $advisorName',
          style: TextStyle(
            fontSize: 16,
            color: AppTheme.textSecondaryOf(context),
          ),
        ),
      ],
    );
  }

  Widget _buildMainContent() {
    switch (_currentState) {
      case ScheduleState.initial:
        return _buildInitialButton();
      case ScheduleState.expanded:
        return _buildScheduleForm();
    }
  }

  Widget _buildInitialButton() {
    return Container(
      width: double.infinity,
      decoration: _cardDecoration(),
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          SizedBox(
            width: double.infinity,
            height: 48,
            child: ElevatedButton.icon(
              onPressed: _isOfflineMode
                  ? null
                  : () => setState(() => _currentState = ScheduleState.expanded),
              icon: const Icon(Icons.event_available_outlined, size: 20),
              label: const Text(
                'Ajukan Jadwal Bimbingan',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                ),
              ),
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 48,
            child: TextButton.icon(
              onPressed: _isOfflineMode
                  ? null
                  : () => setState(() => _currentState = ScheduleState.expanded),
              icon: const Icon(Icons.keyboard_arrow_down_outlined, size: 20),
              label: const Text('Buka formulir pengajuan'),
              style: TextButton.styleFrom(
                foregroundColor: AppTheme.primaryOf(context),
                textStyle: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildScheduleForm() {
    final textPrimary = AppTheme.textPrimaryOf(context);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: _cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pilih Tanggal',
            style: TextStyle(
              color: textPrimary,
              fontWeight: FontWeight.w600,
              fontSize: 15,
            ),
          ),
          const SizedBox(height: 10),
          _buildDateField(),
          const SizedBox(height: 18),
          Text(
            'Atur Waktu',
            style: TextStyle(
              color: textPrimary,
              fontWeight: FontWeight.w600,
              fontSize: 15,
            ),
          ),
          const SizedBox(height: 10),
          _buildTimePicker(),
          if (_hasPublishedAvailability) ...[
            const SizedBox(height: 14),
            _buildAvailabilityHintCard(),
          ],
          if (_isOutsidePublishedAvailability) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.warningBgOf(context),
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                border: Border.all(color: AppTheme.warningBorderOf(context)),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.info_outline,
                    color: AppTheme.warning,
                    size: 18,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Di luar ketersediaan yang dipublikasikan dosen. Anda tetap dapat mengajukan jadwal ini.',
                      style: TextStyle(
                        color: AppTheme.textPrimaryOf(context),
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 18),
          Text(
            'Dosen Pembimbing',
            style: TextStyle(
              color: textPrimary,
              fontWeight: FontWeight.w600,
              fontSize: 15,
            ),
          ),
          const SizedBox(height: 10),
          _buildAdvisorField(),
          const SizedBox(height: 18),
          Text(
            'Mode Bimbingan',
            style: TextStyle(
              color: textPrimary,
              fontWeight: FontWeight.w600,
              fontSize: 15,
            ),
          ),
          const SizedBox(height: 10),
          _buildModeSelector(),
          const SizedBox(height: 18),
          Text(
            'Catatan / Agenda',
              style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
            ),
            const SizedBox(height: 10),
            _buildDescriptionField(),
            const SizedBox(height: 30),
            ElevatedButton(
              onPressed: (_isSubmitting || _isOfflineMode) ? null : _submitSchedule,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                minimumSize: const Size(double.infinity, 55),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                ),
              ),
              child: _isSubmitting
                  ? const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(
                        color: Colors.white,
                        strokeWidth: 2.4,
                      ),
                    )
                  : const Text(
                      'Kirim Pengajuan Jadwal',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
            ),
            const SizedBox(height: 12),
            Center(
              child: SizedBox(
                height: 48,
                child: TextButton.icon(
                  onPressed: () =>
                      setState(() => _currentState = ScheduleState.initial),
                  icon: const Icon(Icons.keyboard_arrow_up_outlined, size: 20),
                  label: const Text('Tutup formulir'),
                  style: TextButton.styleFrom(
                    foregroundColor: AppTheme.primaryOf(context),
                    textStyle: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      );
  }

  Widget _buildDateField() {
    return InkWell(
      onTap: _pickDate,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 15),
        decoration: BoxDecoration(
          color: AppTheme.surfaceVariantOf(context),
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.cardBorderOf(context)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              _selectedDate == null
                  ? 'HH/BB/TTTT'
                  : '${_selectedDate!.day}/${_selectedDate!.month}/${_selectedDate!.year}',
              style: TextStyle(
                color: _selectedDate == null
                    ? AppTheme.textMutedOf(context)
                    : AppTheme.textPrimaryOf(context),
              ),
            ),
            Icon(
              Icons.calendar_today_outlined,
              size: 20,
              color: AppTheme.primaryOf(context),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTimePicker() {
    return Column(
      children: [
        _buildTimePickerBlock(
          title: 'Jam Mulai',
          hourController: _startHourController,
          minuteController: _startMinuteController,
          onHourChanged: (value) {
            setState(() => _startHour = value);
          },
          onMinuteChanged: (value) {
            setState(() => _startMinute = value);
          },
        ),
        const SizedBox(height: 18),
        _buildTimePickerBlock(
          title: 'Jam Selesai',
          hourController: _endHourController,
          minuteController: _endMinuteController,
          onHourChanged: (value) {
            setState(() => _endHour = value);
          },
          onMinuteChanged: (value) {
            setState(() => _endMinute = value);
          },
        ),
      ],
    );
  }

  Widget _buildTimePickerBlock({
    required String title,
    required FixedExtentScrollController hourController,
    required FixedExtentScrollController minuteController,
    required ValueChanged<int> onHourChanged,
    required ValueChanged<int> onMinuteChanged,
  }) {
    return Container(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 8),
      decoration: BoxDecoration(
        color: AppTheme.surfaceVariantOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.cardBorderOf(context)),
      ),
      child: Column(
        children: [
          Text(
            title,
            style: TextStyle(
              color: AppTheme.primaryOf(context),
              fontWeight: FontWeight.w600,
              fontSize: 13,
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 120,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                _timeColumn(
                  label: 'H',
                  count: 24,
                  controller: hourController,
                  onChanged: onHourChanged,
                ),
                const Text(
                  ':',
                  style: TextStyle(fontSize: 24, fontWeight: FontWeight.w600),
                ),
                _timeColumn(
                  label: 'M',
                  count: 60,
                  controller: minuteController,
                  onChanged: onMinuteChanged,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _timeColumn({
    required String label,
    required int count,
    required FixedExtentScrollController controller,
    required ValueChanged<int> onChanged,
  }) {
    return Expanded(
      child: Column(
        children: [
          Text(label, style: TextStyle(color: AppTheme.textMutedOf(context))),
          Expanded(
            child: CupertinoPicker(
              scrollController: controller,
              itemExtent: 40,
              onSelectedItemChanged: onChanged,
              children: List.generate(
                count,
                (index) => Center(
                  child: Text(
                    index.toString().padLeft(2, '0'),
                    style: const TextStyle(fontSize: 20),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAdvisorField() {
    final advisorName = _advisor?['nama']?.toString() ?? '-';

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      decoration: BoxDecoration(
        color: AppTheme.surfaceVariantOf(context),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.cardBorderOf(context)),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 14,
            backgroundColor: AppTheme.primary,
            child: Text(
              _initials(advisorName),
              style: const TextStyle(
                color: Colors.white,
                fontSize: 10,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              advisorName,
              style: const TextStyle(fontSize: 14),
              overflow: TextOverflow.ellipsis,
            ),
          ),
          Icon(
            Icons.lock_outline,
            size: 18,
            color: AppTheme.textMutedOf(context),
          ),
        ],
      ),
    );
  }

  Widget _buildModeSelector() {
    return Row(
      children: [
        Expanded(
          child: _buildModeOption(
            label: 'Daring',
            value: 'online',
            icon: Icons.videocam_outlined,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _buildModeOption(
            label: 'Tatap Muka',
            value: 'offline',
            icon: Icons.meeting_room_outlined,
          ),
        ),
      ],
    );
  }

  Widget _buildModeOption({
    required String label,
    required String value,
    required IconData icon,
  }) {
    final isSelected = _selectedMode == value;
    final primary = AppTheme.primaryOf(context);
    final textSecondary = AppTheme.textSecondaryOf(context);

    return InkWell(
      onTap: () => setState(() => _selectedMode = value),
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
        decoration: BoxDecoration(
          color: isSelected
              ? primary.withValues(alpha: 0.12)
              : AppTheme.surfaceVariantOf(context),
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(
            color: isSelected ? primary : AppTheme.cardBorderOf(context),
            width: isSelected ? 1.6 : 1,
          ),
        ),
        child: Row(
          children: [
            Icon(
              icon,
              color: isSelected ? primary : textSecondary,
              size: 20,
            ),
            const SizedBox(width: 8),
            Text(
              label,
              style: TextStyle(
                color: isSelected ? primary : textSecondary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDescriptionField() {
    final border = AppTheme.cardBorderOf(context);
    return TextField(
      controller: _descriptionController,
      maxLines: 3,
      maxLength: 1000,
      decoration: InputDecoration(
        hintText: 'Topik atau agenda untuk pertemuan ini...',
        filled: true,
        fillColor: AppTheme.surfaceVariantOf(context),
        counterStyle: TextStyle(
          color: AppTheme.textMutedOf(context),
          fontSize: 11,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          borderSide: BorderSide(color: border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          borderSide: BorderSide(color: border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          borderSide: BorderSide(
            color: AppTheme.primaryOf(context),
            width: 1.5,
          ),
        ),
      ),
    );
  }

  Widget _buildScheduleList() {
    if (_scheduleList.isEmpty) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(18),
        decoration: _cardDecoration(),
        child: AppEmptyStateWidget(
          compact: true,
          icon: Icons.event_busy_outlined,
          title: 'Belum ada jadwal bimbingan yang diajukan.',
          actionLabel: 'Ajukan Jadwal',
          onAction: () => setState(() => _currentState = ScheduleState.expanded),
        ),
      );
    }

    return Column(
      children: _scheduleList.map(_buildScheduleItem).toList(),
    );
  }

  Widget _buildScheduleItem(Map<String, dynamic> schedule) {
    final dosen = schedule['dosen'] is Map
        ? Map<String, dynamic>.from(schedule['dosen'])
        : <String, dynamic>{};

    final dosenName = dosen['nama']?.toString() ?? '-';
    final tanggal = schedule['tanggal']?.toString();
    final mulai = schedule['waktu_mulai']?.toString();
    final selesai = schedule['waktu_selesai']?.toString();
    final status = schedule['status_konfirmasi']?.toString();
    final mode = schedule['mode']?.toString() ?? '-';
    final pengaju = schedule['pengaju'] is Map
        ? Map<String, dynamic>.from(schedule['pengaju'])
        : <String, dynamic>{};
    final needsStudentAction = status?.toLowerCase() == 'menunggu' &&
        pengaju['role']?.toString().toLowerCase() == 'dosen';

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => _showDetailOptions(schedule),
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        child: Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(14),
          decoration: _cardDecoration(),
          child: Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: AppTheme.primaryGhostOf(context),
                child: Text(
                  _initials(dosenName),
                  style: TextStyle(
                    color: AppTheme.primaryOf(context),
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${_formatDisplayDate(tanggal)}, ${_formatDisplayTime(mulai)} - ${_formatDisplayTime(selesai)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: AppTheme.textPrimaryOf(context),
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      needsStudentAction
                          ? '$mode • Diajukan oleh $dosenName (Ketuk untuk konfirmasi)'
                          : '$mode dengan $dosenName',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: needsStudentAction
                            ? AppTheme.pending
                            : AppTheme.textSecondaryOf(context),
                        fontSize: 12,
                        fontWeight: needsStudentAction
                            ? FontWeight.w600
                            : FontWeight.w400,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: _statusColor(status).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                  border: Border.all(
                    color: _statusColor(status).withValues(alpha: 0.35),
                  ),
                ),
                child: Text(
                  _formatStatus(status),
                  style: TextStyle(
                    color: _statusColor(status),
                    fontWeight: FontWeight.w600,
                    fontSize: 11,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showDetailOptions(Map<String, dynamic> schedule) {
    final dosen = schedule['dosen'] is Map
        ? Map<String, dynamic>.from(schedule['dosen'])
        : <String, dynamic>{};
    final pengaju = schedule['pengaju'] is Map
        ? Map<String, dynamic>.from(schedule['pengaju'])
        : <String, dynamic>{};

    final jadwalId = int.tryParse(schedule['jadwal_id']?.toString() ?? '');
    final dosenName = dosen['nama']?.toString() ?? '-';
    final tanggal = schedule['tanggal']?.toString();
    final mulai = schedule['waktu_mulai']?.toString();
    final selesai = schedule['waktu_selesai']?.toString();
    final mode = schedule['mode']?.toString() ?? '-';
    final status = schedule['status_konfirmasi']?.toString();
    final catatan = schedule['catatan']?.toString();
    final canRespond = jadwalId != null &&
        status?.toLowerCase() == 'menunggu' &&
        pengaju['role']?.toString().toLowerCase() == 'dosen';

    bool isSubmitting = false;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
      ),
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            Future<void> respond(String newStatus) async {
              if (_isOfflineMode) {
                AppSnackBars.info(
                  this.context,
                  'Mode offline: konfirmasi jadwal membutuhkan koneksi internet.',
                );
                return;
              }
              setSheetState(() => isSubmitting = true);
              try {
                await _mahasiswaService.konfirmasiJadwal(
                  jadwalId!,
                  statusKonfirmasi: newStatus,
                );
                if (sheetCtx.mounted) Navigator.pop(sheetCtx);
                if (!mounted) return;
                AppSnackBars.success(
                  this.context,
                  newStatus == 'dikonfirmasi'
                      ? 'Jadwal bimbingan berhasil dikonfirmasi.'
                      : 'Jadwal bimbingan ditolak.',
                );
                _loadScheduleData();
              } catch (e) {
                if (!mounted) return;
                setSheetState(() => isSubmitting = false);
                AppSnackBars.error(
                  this.context,
                  e.toString().replaceFirst('Exception: ', ''),
                );
              }
            }

            return Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'Detail Jadwal Bimbingan',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
                  ),
                  const Divider(),
                  ListTile(
                    leading: const Icon(Icons.info_outline),
                    title: const Text('Waktu Pelaksanaan'),
                    subtitle: Text(
                      '${_formatDisplayDate(tanggal)}, ${_formatDisplayTime(mulai)} - ${_formatDisplayTime(selesai)}',
                    ),
                  ),
                  ListTile(
                    leading: const Icon(Icons.person_outline),
                    title: Text(dosenName),
                    subtitle: Text('Mode: $mode • Status: ${_formatStatus(status)}'),
                  ),
                  if (catatan != null && catatan.isNotEmpty)
                    ListTile(
                      leading: const Icon(Icons.notes_outlined),
                      title: const Text('Catatan'),
                      subtitle: Text(catatan),
                    ),
                  const SizedBox(height: 8),
                  if (canRespond) ...[
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: isSubmitting ? null : () => respond('ditolak'),
                            icon: const Icon(Icons.close_outlined, size: 18),
                            label: const Text('Tolak'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppTheme.declined,
                              side: const BorderSide(color: AppTheme.declined),
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: ElevatedButton.icon(
                            onPressed:
                                isSubmitting ? null : () => respond('dikonfirmasi'),
                            icon: isSubmitting
                                ? const SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : const Icon(Icons.check_outlined, size: 18),
                            label: const Text(
                              'Terima',
                              style: TextStyle(color: Colors.white),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppTheme.accepted,
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                  ] else
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: () => Navigator.pop(sheetCtx),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primary,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                          ),
                        ),
                        child: const Text(
                          'Tutup',
                          style: TextStyle(color: Colors.white),
                        ),
                      ),
                    ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  BoxDecoration _cardDecoration() {
    return AppTheme.cardDecorationOf(context, radius: AppTheme.radiusLg);
  }
}