// lib/features/anotasi/view/annotation_viewer_page.dart

import 'dart:async';
import 'dart:io';
import 'dart:math' as math;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:syncfusion_flutter_pdfviewer/pdfviewer.dart';

import '../../../model/annotation_model.dart';
import '../../../theme/app_theme.dart';
import '../../../widgets/app_error_widget.dart';
import '../../../widgets/app_loading_widget.dart';
import '../../../widgets/app_snackbars.dart';
import '../data/annotation_service.dart';
import '../data/offline_annotation_cache.dart';

class AnnotationViewerPage extends StatefulWidget {
  final int versiId;
  final int? dokumenId;
  final String documentTitle;
  final bool isDosen;

  const AnnotationViewerPage({
    super.key,
    required this.versiId,
    this.dokumenId,
    required this.documentTitle,
    required this.isDosen,
  });

  @override
  State<AnnotationViewerPage> createState() => _AnnotationViewerPageState();
}

class _AnnotationViewerPageState extends State<AnnotationViewerPage> {
  static const double _pageSpacing = 4.0;

  final AnnotationService _service = AnnotationService();
  final OfflineAnnotationCache _offlineCache = OfflineAnnotationCache.instance;
  final PdfViewerController _pdfController = PdfViewerController();

  String? _signedUrl;
  String? _cachedPdfPath;
  bool _isOfflineMode = false;
  bool _isLoadingPdf = true;
  String? _pdfError;

  List<AnnotationModel> _annotations = [];
  List<AnnotationModel> _offlineDrafts = [];
  bool _isLoadingAnnotations = false;
  int _currentPage = 1;
  int _pageCount = 1;
  List<Size> _pageSizes = [];

  // Dosen annotation creation mode (Decision A3)
  bool _isAddingAnnotationMode = false;
  String _activeAuthorTool = 'komentar'; // komentar | highlight | coretan
  String _statusFilter = 'all';

  // Interactive Highlight drag state (normalized 0.0 - 1.0 on _currentPage)
  Offset? _highlightStartNorm;
  Offset? _highlightCurrentNorm;
  int? _drawingPage;

  // Interactive Coretan freehand strokes (normalized 0.0 - 1.0 on _currentPage)
  final List<List<Offset>> _activeStrokes = [];

  @override
  void initState() {
    super.initState();
    _pdfController.addListener(_onPdfControllerChanged);
    _loadInitialData();
  }

  @override
  void dispose() {
    _pdfController.removeListener(_onPdfControllerChanged);
    _pdfController.dispose();
    super.dispose();
  }

  void _onPdfControllerChanged() {
    if (mounted) {
      setState(() {});
    }
  }

  Future<void> _loadInitialData() async {
    await Future.wait([
      _fetchSignedUrl(),
      _fetchAnnotations(),
    ]);
    await _syncOfflineDraftsIfOnline();
  }

  Future<void> _fetchSignedUrl() async {
    setState(() {
      _isLoadingPdf = true;
      _pdfError = null;
    });

    try {
      final url = await _service.getSignedUrl(widget.versiId);
      if (!mounted) return;
      setState(() {
        _signedUrl = url;
        _isOfflineMode = false;
        _isLoadingPdf = false;
      });
      // Cache PDF in the background for offline reading (T-45)
      unawaited(_offlineCache.cachePdfFromUrl(widget.versiId, url));
    } catch (e) {
      debugPrint('AnnotationViewerPage: getSignedUrl error: $e');
      final cachedPath = await _offlineCache.getCachedPdfPath(widget.versiId);
      if (!mounted) return;
      if (cachedPath != null) {
        setState(() {
          _cachedPdfPath = cachedPath;
          _isOfflineMode = true;
          _pdfError = null;
          _isLoadingPdf = false;
        });
      } else {
        setState(() {
          _pdfError = 'Gagal memuat dokumen PDF. Pastikan tautan masih berlaku.';
          _isLoadingPdf = false;
        });
      }
    }
  }

  Future<void> _fetchAnnotations() async {
    setState(() {
      _isLoadingAnnotations = true;
    });

    try {
      final list = widget.isDosen
          ? await _service.getAnnotationsForDosen(
              widget.versiId,
              status: _statusFilter == 'all' ? null : _statusFilter,
            )
          : await _service.getAnnotationsForMahasiswa(
              widget.versiId,
              status: _statusFilter == 'all' ? null : _statusFilter,
            );

      if (_statusFilter == 'all') {
        unawaited(_offlineCache.saveServerAnnotations(widget.versiId, list));
      }
      final drafts = await _offlineCache.getPendingDraftModels(widget.versiId);

      if (!mounted) return;
      setState(() {
        _annotations = list;
        _offlineDrafts = drafts;
        _isLoadingAnnotations = false;
      });
    } catch (e) {
      debugPrint('AnnotationViewerPage: _fetchAnnotations error: $e');
      final cached = await _offlineCache.getCachedAnnotations(widget.versiId);
      final drafts = await _offlineCache.getPendingDraftModels(widget.versiId);
      if (!mounted) return;
      setState(() {
        _annotations = cached;
        _offlineDrafts = drafts;
        _isOfflineMode = true;
        _isLoadingAnnotations = false;
      });
    }
  }

  Future<void> _syncOfflineDraftsIfOnline() async {
    if (_isOfflineMode || kIsWeb) return;
    final drafts = await _offlineCache.getPendingDraftModels(widget.versiId);
    if (drafts.isEmpty) return;

    try {
      final result = await _offlineCache.syncDraftsAndCheckConflicts(
        versiId: widget.versiId,
        service: _service,
        isDosen: widget.isDosen,
      );
      if (!mounted) return;
      await _fetchAnnotations();
      if (!mounted) return;

      if (result.syncedCount > 0 || result.newFromOthersCount > 0) {
        final parts = <String>[];
        if (result.syncedCount > 0) {
          parts.add('${result.syncedCount} draft offline disinkronkan');
        }
        if (result.newFromOthersCount > 0) {
          parts.add('${result.newFromOthersCount} anotasi baru sejak sinkronisasi terakhir');
        }
        AppSnackBars.info(context, parts.join(' • '));
      }
    } catch (e) {
      debugPrint('AnnotationViewerPage: syncOfflineDraftsIfOnline skipped: $e');
    }
  }

  List<AnnotationModel> get _allAnnotations => [
        ..._annotations,
        ..._offlineDrafts,
      ];

  Rect _pageRectInViewport(int pageNumber, BoxConstraints constraints) {
    final viewportW = constraints.maxWidth;
    final zoom = _pdfController.zoomLevel <= 0 ? 1.0 : _pdfController.zoomLevel;
    final scroll = _pdfController.scrollOffset;

    if (_pageSizes.isEmpty || pageNumber < 1 || pageNumber > _pageSizes.length) {
      return Rect.fromLTWH(0, 0, viewportW * zoom, constraints.maxHeight * zoom);
    }

    double yUnzoomed = 0.0;
    for (int i = 0; i < pageNumber - 1; i++) {
      final s = _pageSizes[i];
      final aspect = s.width > 0 ? (s.height / s.width) : 1.414;
      yUnzoomed += (viewportW * aspect) + _pageSpacing;
    }

    final currentSize = _pageSizes[pageNumber - 1];
    final currentAspect =
        currentSize.width > 0 ? (currentSize.height / currentSize.width) : 1.414;
    final pageW = viewportW * zoom;
    final pageH = (viewportW * currentAspect) * zoom;

    return Rect.fromLTWH(
      -scroll.dx,
      yUnzoomed * zoom - scroll.dy,
      pageW,
      pageH,
    );
  }

  Offset _viewportPointToNormalized(
    Offset localPos,
    int pageNumber,
    BoxConstraints constraints,
  ) {
    final rect = _pageRectInViewport(pageNumber, constraints);
    final nx = rect.width > 0 ? ((localPos.dx - rect.left) / rect.width) : 0.5;
    final ny = rect.height > 0 ? ((localPos.dy - rect.top) / rect.height) : 0.5;
    return Offset(nx.clamp(0.0, 1.0), ny.clamp(0.0, 1.0));
  }

  void _onPdfTapDetails(PdfGestureDetails details) {
    if (!_isAddingAnnotationMode || !widget.isDosen) return;
    if (_activeAuthorTool != 'komentar') return;
    if (details.pageNumber < 1 || details.pageNumber > _pageCount) return;

    double nx = 0.5;
    double ny = 0.5;
    if (details.pageNumber <= _pageSizes.length) {
      final size = _pageSizes[details.pageNumber - 1];
      if (size.width > 0 && size.height > 0) {
        nx = (details.pagePosition.dx / size.width).clamp(0.0, 1.0);
        ny = (details.pagePosition.dy / size.height).clamp(0.0, 1.0);
      }
    }

    _showCreateAnnotationDialog(
      halaman: details.pageNumber,
      x: nx,
      y: ny,
      initialTipe: 'komentar',
    );
  }

  void _onDocumentLoaded(PdfDocumentLoadedDetails details) {
    final pages = details.document.pages;
    final sizes = <Size>[
      for (int i = 0; i < pages.count; i++) pages[i].size,
    ];
    if (!mounted) return;
    setState(() {
      _pageCount = pages.count;
      _pageSizes = sizes;
    });
  }

  void _onDocumentLoadFailed(PdfDocumentLoadFailedDetails details) {
    debugPrint('AnnotationViewerPage: PDF load failed: ${details.error} - ${details.description}');
    if (!mounted) return;
    setState(() {
      _pdfError = 'Gagal memuat dokumen PDF (${details.description}).';
      _isLoadingPdf = false;
    });
  }

  Future<void> _showCreateAnnotationDialog({
    required int halaman,
    required double x,
    required double y,
    double? lebar,
    double? tinggi,
    List<dynamic>? dataCoretan,
    String initialTipe = 'komentar',
  }) async {
    final kontenController = TextEditingController();
    String selectedTipe = initialTipe;

    await showDialog<void>(
      context: context,
      builder: (dialogCtx) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
              title: Row(
                children: [
                  const Icon(Icons.note_add_outlined, color: AppTheme.primary),
                  const SizedBox(width: 8),
                  Text('Anotasi Halaman $halaman', style: const TextStyle(fontSize: 18)),
                ],
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Tipe Anotasi:',
                    style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                  ),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: [
                      ChoiceChip(
                        label: const Text('Komentar'),
                        selected: selectedTipe == 'komentar',
                        onSelected: (_) => setDialogState(() => selectedTipe = 'komentar'),
                      ),
                      ChoiceChip(
                        label: const Text('Highlight'),
                        selected: selectedTipe == 'highlight',
                        onSelected: (_) => setDialogState(() => selectedTipe = 'highlight'),
                      ),
                      ChoiceChip(
                        label: const Text('Coretan'),
                        selected: selectedTipe == 'coretan',
                        onSelected: (_) => setDialogState(() => selectedTipe = 'coretan'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Catatan / Masukan:',
                    style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: kontenController,
                    maxLines: 3,
                    decoration: InputDecoration(
                      hintText: 'Tuliskan catatan perbaikan untuk mahasiswa...',
                      hintStyle: TextStyle(color: AppTheme.textMutedOf(context), fontSize: 13),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                      ),
                    ),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogCtx),
                  child: const Text('Batal'),
                ),
                ElevatedButton(
                  onPressed: () async {
                    final text = kontenController.text.trim();
                    if (text.isEmpty) return;

                    final effectiveLebar = selectedTipe == 'highlight'
                        ? (lebar ?? 0.22)
                        : lebar;
                    final effectiveTinggi = selectedTipe == 'highlight'
                        ? (tinggi ?? 0.05)
                        : tinggi;

                    Navigator.pop(dialogCtx);
                    setState(() {
                      _isAddingAnnotationMode = false;
                      _activeStrokes.clear();
                      _highlightStartNorm = null;
                      _highlightCurrentNorm = null;
                      _drawingPage = null;
                    });

                    try {
                      if (_isOfflineMode && !kIsWeb) {
                        await _offlineCache.saveDraftAnnotation(
                          versiId: widget.versiId,
                          halaman: halaman,
                          x: x,
                          y: y,
                          lebar: effectiveLebar,
                          tinggi: effectiveTinggi,
                          tipe: selectedTipe,
                          konten: text,
                          dataCoretan: dataCoretan,
                        );
                        final drafts =
                            await _offlineCache.getPendingDraftModels(widget.versiId);
                        if (!mounted) return;
                        setState(() => _offlineDrafts = drafts);
                        AppSnackBars.info(
                          context,
                          'Draft anotasi disimpan offline. Akan disinkronkan saat online.',
                        );
                        return;
                      }

                      await _service.createAnnotation(
                        versiId: widget.versiId,
                        halaman: halaman,
                        x: x,
                        y: y,
                        lebar: effectiveLebar,
                        tinggi: effectiveTinggi,
                        tipe: selectedTipe,
                        konten: text,
                        dataCoretan: dataCoretan,
                      );

                      if (!mounted) return;
                      AppSnackBars.success(context, 'Anotasi berhasil ditambahkan.');
                      _fetchAnnotations();
                    } catch (e) {
                      debugPrint('Error creating annotation: $e');
                      if (!kIsWeb && (Platform.isAndroid || Platform.isIOS || Platform.isMacOS)) {
                        await _offlineCache.saveDraftAnnotation(
                          versiId: widget.versiId,
                          halaman: halaman,
                          x: x,
                          y: y,
                          lebar: effectiveLebar,
                          tinggi: effectiveTinggi,
                          tipe: selectedTipe,
                          konten: text,
                          dataCoretan: dataCoretan,
                        );
                        final drafts =
                            await _offlineCache.getPendingDraftModels(widget.versiId);
                        if (!mounted) return;
                        setState(() {
                          _isOfflineMode = true;
                          _offlineDrafts = drafts;
                        });
                        AppSnackBars.info(
                          context,
                          'Koneksi terputus: anotasi disimpan sebagai draft offline.',
                        );
                      } else if (mounted) {
                        AppSnackBars.error(
                          context,
                          'Gagal membuat anotasi: ${e.toString().replaceFirst('Exception: ', '')}',
                        );
                      }
                    }
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                    ),
                  ),
                  child: const Text('Simpan', style: TextStyle(color: Colors.white)),
                ),
              ],
            );
          },
        );
      },
    );

    kontenController.dispose();
  }

  Future<void> _showAnnotationDetailSheet(AnnotationModel anotasi) async {
    final replyController = TextEditingController();
    final isDraft = anotasi.isLocalDraft || anotasi.anotasiId <= 0;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (sheetContext) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            final dateStr = anotasi.createdAt != null
                ? '${anotasi.createdAt!.day.toString().padLeft(2, '0')}/${anotasi.createdAt!.month.toString().padLeft(2, '0')}/${anotasi.createdAt!.year} ${anotasi.createdAt!.hour.toString().padLeft(2, '0')}:${anotasi.createdAt!.minute.toString().padLeft(2, '0')}'
                : '-';

            Color statusColor;
            Color statusBg;
            String statusLabel;
            switch (anotasi.status) {
              case AnnotationStatus.resolved:
                statusColor = AppTheme.accepted;
                statusBg = AppTheme.acceptedBgOf(context);
                statusLabel = 'Selesai (Resolved)';
                break;
              case AnnotationStatus.revised:
                statusColor = AppTheme.info;
                statusBg = AppTheme.infoBgOf(context);
                statusLabel = 'Sudah Direvisi';
                break;
              case AnnotationStatus.open:
                statusColor = AppTheme.pending;
                statusBg = AppTheme.pendingBgOf(context);
                statusLabel = 'Perlu Revisi (Open)';
                break;
            }

            final surface = AppTheme.surfaceOf(context);
            final surfaceVariant = AppTheme.surfaceVariantOf(context);
            final cardBorder = AppTheme.cardBorderOf(context);
            final textPrimary = AppTheme.textPrimaryOf(context);
            final textMuted = AppTheme.textMutedOf(context);
            final primary = AppTheme.primaryOf(context);

            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom,
              ),
              child: Container(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(context).size.height * 0.75,
                ),
                decoration: BoxDecoration(
                  color: surface,
                  borderRadius:
                      const BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Sheet Handle
                    Container(
                      margin: const EdgeInsets.only(top: 10, bottom: 6),
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: cardBorder,
                        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                      ),
                    ),
                    // Header
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Text(
                                      anotasi.authorName,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w600,
                                        fontSize: 16,
                                      ),
                                    ),
                                    const SizedBox(width: 6),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 6,
                                        vertical: 2,
                                      ),
                                      decoration: BoxDecoration(
                                        color: AppTheme.primaryGhostOf(context),
                                        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                                      ),
                                      child: Text(
                                        anotasi.tipe.name.toUpperCase(),
                                        style: TextStyle(
                                          color: primary,
                                          fontSize: 10,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  'Hal ${anotasi.halaman} • $dateStr',
                                  style: TextStyle(color: textMuted, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: statusBg,
                              borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                              border: Border.all(color: statusColor.withValues(alpha: 0.4)),
                            ),
                            child: Text(
                              statusLabel,
                              style: TextStyle(
                                color: statusColor,
                                fontWeight: FontWeight.w600,
                                fontSize: 12,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Divider(height: 1),
                    // Body / Notes
                    Padding(
                      padding: const EdgeInsets.all(20),
                      child: Align(
                        alignment: Alignment.centerLeft,
                        child: Text(
                          anotasi.konten ?? 'Tidak ada catatan teks.',
                          style: TextStyle(fontSize: 15, height: 1.4, color: textPrimary),
                        ),
                      ),
                    ),
                    if (isDraft)
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 4),
                        child: Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppTheme.pendingBgOf(context),
                            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                          ),
                          child: Text(
                            'Draft offline — tunggu hingga tersinkronisasi ke server sebelum mengirim balasan atau mengubah status.',
                            style: TextStyle(
                              color: AppTheme.pending,
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ),
                    // Lifecycle Action Button (only for synced server annotations)
                    if (!isDraft && !widget.isDosen && anotasi.status == AnnotationStatus.open)
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 4),
                        child: SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            icon: const Icon(Icons.check_circle_outline, size: 18),
                            label: const Text('Tandai Sudah Direvisi'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppTheme.info,
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                              ),
                            ),
                            onPressed: () async {
                              try {
                                await _service.markRevised(anotasi.anotasiId);
                                if (sheetContext.mounted) {
                                  Navigator.pop(sheetContext);
                                }
                                if (!mounted) return;
                                AppSnackBars.success(
                                  this.context,
                                  'Anotasi berhasil ditandai sebagai revised.',
                                );
                                _fetchAnnotations();
                              } catch (e) {
                                debugPrint('Error marking revised: $e');
                                if (!mounted) return;
                                AppSnackBars.error(
                                  this.context,
                                  'Gagal memperbarui status: ${e.toString().replaceFirst('Exception: ', '')}',
                                );
                              }
                            },
                          ),
                        ),
                      ),
                    if (!isDraft && widget.isDosen && anotasi.status != AnnotationStatus.resolved)
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 4),
                        child: SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            icon: const Icon(Icons.task_alt_outlined, size: 18),
                            label: const Text('Selesaikan Anotasi (Resolved)'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppTheme.accepted,
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                              ),
                            ),
                            onPressed: () async {
                              try {
                                await _service.markResolved(anotasi.anotasiId);
                                if (sheetContext.mounted) {
                                  Navigator.pop(sheetContext);
                                }
                                if (!mounted) return;
                                AppSnackBars.success(
                                  this.context,
                                  'Anotasi berhasil diselesaikan.',
                                );
                                _fetchAnnotations();
                              } catch (e) {
                                debugPrint('Error marking resolved: $e');
                                if (!mounted) return;
                                AppSnackBars.error(
                                  this.context,
                                  'Gagal menyelesaikan anotasi: ${e.toString().replaceFirst('Exception: ', '')}',
                                );
                              }
                            },
                          ),
                        ),
                      ),
                    const Divider(height: 16),
                    // Reply Thread
                    Expanded(
                      child: anotasi.replies.isEmpty
                          ? Center(
                              child: Text(
                                'Belum ada balasan diskusi.',
                                style: TextStyle(color: textMuted, fontSize: 13),
                              ),
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                              itemCount: anotasi.replies.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 10),
                              itemBuilder: (context, idx) {
                                final r = anotasi.replies[idx];
                                final rDate = r.createdAt != null
                                    ? '${r.createdAt!.hour.toString().padLeft(2, '0')}:${r.createdAt!.minute.toString().padLeft(2, '0')}'
                                    : '';
                                return Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: surfaceVariant,
                                    borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                                    border: Border.all(color: cardBorder),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Text(
                                            r.authorName,
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w600,
                                              fontSize: 13,
                                            ),
                                          ),
                                          const Spacer(),
                                          Text(
                                            rDate,
                                            style: TextStyle(color: textMuted, fontSize: 11),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(r.konten, style: const TextStyle(fontSize: 13)),
                                    ],
                                  ),
                                );
                              },
                            ),
                    ),
                    // Reply Input (disabled for unsynced offline drafts)
                    if (!isDraft)
                      Container(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                        decoration: BoxDecoration(
                          color: surface,
                          border: Border(top: BorderSide(color: cardBorder)),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: replyController,
                                decoration: InputDecoration(
                                  hintText: 'Tulis balasan...',
                                  hintStyle: TextStyle(fontSize: 13, color: textMuted),
                                  contentPadding: const EdgeInsets.symmetric(
                                    horizontal: 14,
                                    vertical: 10,
                                  ),
                                  filled: true,
                                  fillColor: surfaceVariant,
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(AppTheme.radiusLg),
                                    borderSide: BorderSide.none,
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            IconButton(
                              tooltip: 'Kirim balasan',
                              icon: Icon(Icons.send_outlined, color: primary),
                              onPressed: () async {
                                final text = replyController.text.trim();
                                if (text.isEmpty) return;

                                replyController.clear();
                                try {
                                  await _service.reply(
                                    anotasiId: anotasi.anotasiId,
                                    konten: text,
                                    isDosen: widget.isDosen,
                                  );
                                  if (sheetContext.mounted) {
                                    Navigator.pop(sheetContext);
                                  }
                                  if (!mounted) return;
                                  _fetchAnnotations();
                                } catch (e) {
                                  debugPrint('Error replying annotation: $e');
                                  if (!mounted) return;
                                  AppSnackBars.error(
                                    this.context,
                                    'Gagal mengirim balasan: ${e.toString().replaceFirst('Exception: ', '')}',
                                  );
                                }
                              },
                            ),
                          ],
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

    replyController.dispose();
  }

  void _showCrossVersionSummarySheet() {
    if (widget.dokumenId == null) return;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return FutureBuilder<Map<String, dynamic>>(
          future: _service.getCrossVersionSummary(widget.dokumenId!),
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return Container(
                height: 250,
                decoration: BoxDecoration(
                  color: AppTheme.surfaceOf(context),
                  borderRadius:
                      const BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
                ),
                child: const Center(child: AppLoadingWidget()),
              );
            }

            if (snapshot.hasError || !snapshot.hasData) {
              return Container(
                height: 200,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceOf(context),
                  borderRadius:
                      const BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
                ),
                child: const Center(child: Text('Gagal memuat ringkasan anotasi versi.')),
              );
            }

            final data = snapshot.data!;
            final versions = (data['versi'] as List?) ?? [];

            return Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: AppTheme.surfaceOf(context),
                borderRadius:
                    const BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(Icons.history_outlined, color: AppTheme.primaryOf(context)),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text(
                          'Ringkasan Anotasi Lintas Versi',
                          style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Flexible(
                    child: ListView.separated(
                      shrinkWrap: true,
                      itemCount: versions.length,
                      separatorBuilder: (_, __) => const Divider(height: 16),
                      itemBuilder: (context, idx) {
                        final v = versions[idx] as Map;
                        return Row(
                          children: [
                            Container(
                              padding:
                                  const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                              decoration: BoxDecoration(
                                color: AppTheme.primaryGhostOf(context),
                                borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                              ),
                              child: Text(
                                'v${v['nomor_versi']}',
                                style: TextStyle(
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.primaryOf(context),
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    v['file_name']?.toString() ?? 'Dokumen',
                                    style: const TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w600,
                                    ),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    'Total: ${v['total']} • Terbuka: ${v['open']} • Direvisi: ${v['revised']} • Selesai: ${v['resolved']}',
                                    style: TextStyle(
                                      fontSize: 11,
                                      color: AppTheme.textSecondaryOf(context),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        );
                      },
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

  Color _colorForStatus(AnnotationStatus status) {
    switch (status) {
      case AnnotationStatus.resolved:
        return AppTheme.accepted;
      case AnnotationStatus.revised:
        return AppTheme.info;
      case AnnotationStatus.open:
        return AppTheme.pending;
    }
  }

  List<Widget> _buildAnnotationOverlays(BoxConstraints constraints) {
    final widgets = <Widget>[];

    for (final anotasi in _allAnnotations) {
      final pageRect = _pageRectInViewport(anotasi.halaman, constraints);
      // Skip pages completely outside the visible viewport
      if (pageRect.bottom < -40 || pageRect.top > constraints.maxHeight + 40) {
        continue;
      }

      final pinColor = _colorForStatus(anotasi.status);

      if (anotasi.tipe == AnnotationType.highlight) {
        final wNorm = (anotasi.lebar ?? 0.18).clamp(0.02, 1.0);
        final hNorm = (anotasi.tinggi ?? 0.04).clamp(0.015, 1.0);
        final left = pageRect.left + anotasi.x * pageRect.width;
        final top = pageRect.top + anotasi.y * pageRect.height;
        final width = wNorm * pageRect.width;
        final height = hNorm * pageRect.height;

        widgets.add(
          Positioned(
            left: left,
            top: top,
            width: width,
            height: height,
            child: GestureDetector(
              onTap: () => _showAnnotationDetailSheet(anotasi),
              child: Container(
                decoration: BoxDecoration(
                  color: pinColor.withValues(alpha: 0.28),
                  border: Border.all(color: pinColor, width: 1.5),
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
            ),
          ),
        );
      } else if (anotasi.tipe == AnnotationType.coretan &&
          anotasi.dataCoretan != null &&
          anotasi.dataCoretan!.isNotEmpty) {
        widgets.add(
          Positioned(
            left: pageRect.left,
            top: pageRect.top,
            width: pageRect.width,
            height: pageRect.height,
            child: IgnorePointer(
              child: CustomPaint(
                painter: _CoretanPainter(
                  rawData: anotasi.dataCoretan!,
                  color: pinColor,
                ),
              ),
            ),
          ),
        );
        widgets.add(
          Positioned(
            left: (pageRect.left + anotasi.x * pageRect.width - 12)
                .clamp(0.0, constraints.maxWidth - 32),
            top: (pageRect.top + anotasi.y * pageRect.height - 12)
                .clamp(0.0, constraints.maxHeight - 32),
            child: GestureDetector(
              onTap: () => _showAnnotationDetailSheet(anotasi),
              child: _buildPinBadge(pinColor, Icons.gesture_outlined),
            ),
          ),
        );
      } else {
        final posX = (pageRect.left + anotasi.x * pageRect.width - 14)
            .clamp(0.0, constraints.maxWidth - 36);
        final posY = (pageRect.top + anotasi.y * pageRect.height - 14)
            .clamp(0.0, constraints.maxHeight - 36);

        widgets.add(
          Positioned(
            left: posX,
            top: posY,
            child: GestureDetector(
              onTap: () => _showAnnotationDetailSheet(anotasi),
              child: _buildPinBadge(pinColor, Icons.chat_bubble_outline),
            ),
          ),
        );
      }
    }

    return widgets;
  }

  Widget _buildPinBadge(Color pinColor, IconData icon) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: pinColor,
        shape: BoxShape.circle,
        border: Border.all(color: Colors.white, width: 2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.2),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Icon(icon, size: 16, color: Colors.white),
    );
  }

  void _finishCoretanDrawing() {
    if (_activeStrokes.isEmpty) return;

    double minX = 1.0;
    double minY = 1.0;
    double maxX = 0.0;
    double maxY = 0.0;
    final serialized = <List<Map<String, double>>>[];

    for (final stroke in _activeStrokes) {
      if (stroke.isEmpty) continue;
      final pts = <Map<String, double>>[];
      for (final p in stroke) {
        minX = math.min(minX, p.dx);
        minY = math.min(minY, p.dy);
        maxX = math.max(maxX, p.dx);
        maxY = math.max(maxY, p.dy);
        pts.add({'x': p.dx, 'y': p.dy});
      }
      serialized.add(pts);
    }

    if (serialized.isEmpty) return;

    _showCreateAnnotationDialog(
      halaman: _drawingPage ?? _currentPage,
      x: minX.clamp(0.0, 1.0),
      y: minY.clamp(0.0, 1.0),
      lebar: (maxX - minX).clamp(0.01, 1.0),
      tinggi: (maxY - minY).clamp(0.01, 1.0),
      dataCoretan: serialized,
      initialTipe: 'coretan',
    );
  }

  @override
  Widget build(BuildContext context) {
    final surface = AppTheme.surfaceOf(context);
    final textPrimary = AppTheme.textPrimaryOf(context);
    final textMuted = AppTheme.textMutedOf(context);

    return Scaffold(
      backgroundColor: AppTheme.backgroundOf(context),
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              widget.documentTitle,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              overflow: TextOverflow.ellipsis,
            ),
            Text(
              'Halaman $_currentPage dari $_pageCount',
              style: TextStyle(fontSize: 12, color: textMuted),
            ),
          ],
        ),
        backgroundColor: surface,
        foregroundColor: textPrimary,
        elevation: 0,
        bottom: _isLoadingAnnotations
            ? const PreferredSize(
                preferredSize: Size.fromHeight(2),
                child: LinearProgressIndicator(minHeight: 2),
              )
            : null,
        actions: [
          if (_offlineDrafts.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.cloud_upload_outlined, color: AppTheme.warning),
              tooltip: 'Sinkronkan Draft Offline (${_offlineDrafts.length})',
              onPressed: _syncOfflineDraftsIfOnline,
            ),
          // Filter popup
          PopupMenuButton<String>(
            icon: const Icon(Icons.filter_list_outlined),
            tooltip: 'Filter Anotasi',
            onSelected: (val) {
              setState(() => _statusFilter = val);
              _fetchAnnotations();
            },
            itemBuilder: (context) => const [
              PopupMenuItem(value: 'all', child: Text('Semua Status')),
              PopupMenuItem(value: 'open', child: Text('Hanya Open (Perlu Revisi)')),
              PopupMenuItem(value: 'revised', child: Text('Hanya Direvisi')),
              PopupMenuItem(value: 'resolved', child: Text('Hanya Selesai')),
            ],
          ),
          // Cross-version summary button (T-12)
          if (widget.dokumenId != null)
            IconButton(
              icon: const Icon(Icons.summarize_outlined),
              tooltip: 'Ringkasan Lintas Versi',
              onPressed: _showCrossVersionSummarySheet,
            ),
          // Dosen Add Annotation Toggle (T-13, Decision A3)
          if (widget.isDosen)
            IconButton(
              icon: Icon(
                _isAddingAnnotationMode
                    ? Icons.edit_note_outlined
                    : Icons.add_comment_outlined,
                color: _isAddingAnnotationMode ? AppTheme.warning : AppTheme.primary,
              ),
              tooltip: _isAddingAnnotationMode
                  ? 'Tutup Mode Anotasi'
                  : 'Tambah Anotasi',
              onPressed: () {
                setState(() {
                  _isAddingAnnotationMode = !_isAddingAnnotationMode;
                  _activeStrokes.clear();
                  _highlightStartNorm = null;
                  _highlightCurrentNorm = null;
                  _drawingPage = null;
                });
              },
            ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_isLoadingPdf) {
      return const Center(child: AppLoadingWidget());
    }

    if (_pdfError != null || (_signedUrl == null && _cachedPdfPath == null)) {
      return AppErrorWidget(
        message: _pdfError ?? 'Gagal memuat PDF',
        onRetry: _loadInitialData,
      );
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        final targetPage = _drawingPage ?? _currentPage;
        final targetRect = _pageRectInViewport(targetPage, constraints);

        return Stack(
          children: [
            // PDF Viewer layer (online signed URL or offline cached file)
            if (_isOfflineMode && _cachedPdfPath != null && !kIsWeb)
              SfPdfViewer.file(
                File(_cachedPdfPath!),
                controller: _pdfController,
                pageSpacing: _pageSpacing,
                onDocumentLoaded: _onDocumentLoaded,
                onDocumentLoadFailed: _onDocumentLoadFailed,
                onTap: _onPdfTapDetails,
                onZoomLevelChanged: (_) {
                  if (mounted) setState(() {});
                },
                onPageChanged: (details) {
                  setState(() {
                    _currentPage = details.newPageNumber;
                  });
                },
              )
            else
              SfPdfViewer.network(
                _signedUrl!,
                controller: _pdfController,
                pageSpacing: _pageSpacing,
                onDocumentLoaded: _onDocumentLoaded,
                onDocumentLoadFailed: _onDocumentLoadFailed,
                onTap: _onPdfTapDetails,
                onZoomLevelChanged: (_) {
                  if (mounted) setState(() {});
                },
                onPageChanged: (details) {
                  setState(() {
                    _currentPage = details.newPageNumber;
                  });
                },
              ),

            // Annotation overlay layer aligned to page zoom & scroll
            ..._buildAnnotationOverlays(constraints),

            // Active interactive Highlight drag preview
            if (_highlightStartNorm != null && _highlightCurrentNorm != null)
              Positioned(
                left: targetRect.left +
                    math.min(_highlightStartNorm!.dx, _highlightCurrentNorm!.dx) *
                        targetRect.width,
                top: targetRect.top +
                    math.min(_highlightStartNorm!.dy, _highlightCurrentNorm!.dy) *
                        targetRect.height,
                width: (_highlightStartNorm!.dx - _highlightCurrentNorm!.dx).abs() *
                    targetRect.width,
                height: (_highlightStartNorm!.dy - _highlightCurrentNorm!.dy).abs() *
                    targetRect.height,
                child: IgnorePointer(
                  child: Container(
                    decoration: BoxDecoration(
                      color: AppTheme.pending.withValues(alpha: 0.30),
                      border: Border.all(color: AppTheme.pending, width: 2),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
              ),

            // Active interactive Coretan preview
            if (_activeStrokes.isNotEmpty)
              Positioned(
                left: targetRect.left,
                top: targetRect.top,
                width: targetRect.width,
                height: targetRect.height,
                child: IgnorePointer(
                  child: CustomPaint(
                    painter: _CoretanPainter(
                      rawData: _activeStrokes
                          .map((s) => s.map((p) => {'x': p.dx, 'y': p.dy}).toList())
                          .toList(),
                      color: AppTheme.pending,
                    ),
                  ),
                ),
              ),

            // Gesture layer for Highlight drag-box and Coretan freehand drawing
            if (_isAddingAnnotationMode &&
                widget.isDosen &&
                (_activeAuthorTool == 'highlight' || _activeAuthorTool == 'coretan'))
              Positioned.fill(
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onPanStart: (details) {
                    final page = _currentPage;
                    final norm = _viewportPointToNormalized(
                      details.localPosition,
                      page,
                      constraints,
                    );
                    setState(() {
                      _drawingPage = page;
                      if (_activeAuthorTool == 'highlight') {
                        _highlightStartNorm = norm;
                        _highlightCurrentNorm = norm;
                      } else {
                        _activeStrokes.add([norm]);
                      }
                    });
                  },
                  onPanUpdate: (details) {
                    final page = _drawingPage ?? _currentPage;
                    final norm = _viewportPointToNormalized(
                      details.localPosition,
                      page,
                      constraints,
                    );
                    setState(() {
                      if (_activeAuthorTool == 'highlight') {
                        _highlightCurrentNorm = norm;
                      } else if (_activeStrokes.isNotEmpty) {
                        _activeStrokes.last.add(norm);
                      }
                    });
                  },
                  onPanEnd: (_) {
                    if (_activeAuthorTool == 'highlight' &&
                        _highlightStartNorm != null &&
                        _highlightCurrentNorm != null) {
                      final left =
                          math.min(_highlightStartNorm!.dx, _highlightCurrentNorm!.dx);
                      final top =
                          math.min(_highlightStartNorm!.dy, _highlightCurrentNorm!.dy);
                      final width =
                          (_highlightStartNorm!.dx - _highlightCurrentNorm!.dx).abs();
                      final height =
                          (_highlightStartNorm!.dy - _highlightCurrentNorm!.dy).abs();

                      final page = _drawingPage ?? _currentPage;
                      _showCreateAnnotationDialog(
                        halaman: page,
                        x: left.clamp(0.0, 1.0),
                        y: top.clamp(0.0, 1.0),
                        lebar: width < 0.015 ? 0.22 : width.clamp(0.015, 1.0),
                        tinggi: height < 0.015 ? 0.04 : height.clamp(0.015, 1.0),
                        initialTipe: 'highlight',
                      );
                    }
                  },
                ),
              ),

            // Offline cache banner (F-DOC-08)
            if (_isOfflineMode)
              Positioned(
                top: 8,
                left: 16,
                right: 16,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: AppTheme.primary,
                    borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.offline_pin_outlined, color: Colors.white, size: 18),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Menampilkan versi cache. Anotasi akan tersinkronisasi saat daring.',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),

            // Interactive authoring toolbar for Dosen
            if (_isAddingAnnotationMode && widget.isDosen)
              Positioned(
                top: _isOfflineMode ? 52 : 8,
                left: 16,
                right: 16,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: AppTheme.surfaceOf(context),
                    borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                    border: Border.all(color: AppTheme.warning, width: 1.5),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.14),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          _buildToolChip('komentar', 'Komentar', Icons.chat_bubble_outline),
                          const SizedBox(width: 6),
                          _buildToolChip('highlight', 'Highlight', Icons.highlight_outlined),
                          const SizedBox(width: 6),
                          _buildToolChip('coretan', 'Coretan', Icons.gesture_outlined),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        _activeAuthorTool == 'komentar'
                            ? 'Ketuk posisi pada halaman PDF untuk menempatkan pin komentar.'
                            : _activeAuthorTool == 'highlight'
                                ? 'Seret kotak di atas area PDF yang ingin di-highlight.'
                                : 'Gambar coretan bebas di halaman PDF, lalu tekan Simpan.',
                        style: TextStyle(
                          color: AppTheme.textSecondaryOf(context),
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      if (_activeAuthorTool == 'coretan' && _activeStrokes.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            TextButton(
                              onPressed: () => setState(() => _activeStrokes.clear()),
                              child: const Text('Bersihkan'),
                            ),
                            const SizedBox(width: 8),
                            ElevatedButton.icon(
                              onPressed: _finishCoretanDrawing,
                              icon: const Icon(Icons.check, size: 16),
                              label: const Text('Simpan Coretan'),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppTheme.primary,
                                foregroundColor: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ),
          ],
        );
      },
    );
  }

  Widget _buildToolChip(String tool, String label, IconData icon) {
    final selected = _activeAuthorTool == tool;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        onTap: () {
          setState(() {
            _activeAuthorTool = tool;
            _activeStrokes.clear();
            _highlightStartNorm = null;
            _highlightCurrentNorm = null;
            _drawingPage = null;
          });
        },
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 6),
          decoration: BoxDecoration(
            color: selected ? AppTheme.primary : AppTheme.surfaceVariantOf(context),
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 14,
                color: selected ? Colors.white : AppTheme.textPrimaryOf(context),
              ),
              const SizedBox(width: 4),
              Flexible(
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                    color: selected ? Colors.white : AppTheme.textPrimaryOf(context),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CoretanPainter extends CustomPainter {
  final List<dynamic> rawData;
  final Color color;

  const _CoretanPainter({
    required this.rawData,
    required this.color,
  });

  @override
  void paint(Canvas canvas, Size size) {
    if (size.width <= 0 || size.height <= 0) return;

    final paint = Paint()
      ..color = color
      ..strokeWidth = 2.6
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..style = PaintingStyle.stroke;

    // Support both list-of-strokes [[{x,y}, ...], ...] and flat [{x,y}, ...]
    if (rawData.isNotEmpty && rawData.first is List) {
      for (final strokeRaw in rawData) {
        if (strokeRaw is List) {
          _drawStroke(canvas, size, strokeRaw, paint);
        }
      }
    } else {
      _drawStroke(canvas, size, rawData, paint);
    }
  }

  void _drawStroke(Canvas canvas, Size size, List<dynamic> pointsRaw, Paint paint) {
    final points = <Offset>[];
    for (final pt in pointsRaw) {
      if (pt is Map) {
        final x = (pt['x'] as num?)?.toDouble();
        final y = (pt['y'] as num?)?.toDouble();
        if (x != null && y != null) {
          points.add(Offset(x * size.width, y * size.height));
        }
      }
    }

    if (points.isEmpty) return;
    if (points.length == 1) {
      canvas.drawCircle(points.first, 2.0, paint..style = PaintingStyle.fill);
      paint.style = PaintingStyle.stroke;
      return;
    }

    final path = Path()..moveTo(points.first.dx, points.first.dy);
    for (int i = 1; i < points.length; i++) {
      path.lineTo(points[i].dx, points[i].dy);
    }
    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant _CoretanPainter oldDelegate) {
    return oldDelegate.rawData != rawData || oldDelegate.color != color;
  }
}
