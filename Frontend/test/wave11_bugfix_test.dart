import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tassist/core/api_client.dart';
import 'package:tassist/features/chatbot/data/chatbot_service.dart';
import 'package:tassist/features/chatbot/view/chatbot_page.dart';
import 'package:tassist/model/chatbot_model.dart';
import 'package:tassist/model/models.dart';

class _FakeErrorChatbotService extends ChatbotService {
  Exception? nextSendError;

  @override
  Future<Map<String, dynamic>> sendMessage(String pesan, {int? percakapanId}) async {
    if (nextSendError != null) {
      throw nextSendError!;
    }
    return {
      'percakapan_id': 1,
      'judul_percakapan': 'Tes',
      'pesan_asisten': ChatbotPesanModel(
        id: 2,
        role: 'assistant',
        pesan: 'Jawaban OK',
      ),
    };
  }
}

void main() {
  group('StudentModel Wave 11 fixes (T-89, T-93)', () {
    test('scales <= 1% progress accurately without multiplying by 100', () {
      final onePercent = StudentModel.fromBimbinganJson({
        'bimbingan_id': 10,
        'status_bimbingan': 'aktif',
        'tanggal_mulai': '2026-10-01',
        'mahasiswa': {'nama': 'Budi', 'nim': '123', 'prodi': 'TI'},
        'progres_terkini': {'persentase': 1},
      });
      expect(onePercent.progress, closeTo(0.01, 0.0001));

      final halfPercent = StudentModel.fromBimbinganJson({
        'bimbingan_id': 11,
        'status_bimbingan': 'aktif',
        'tanggal_mulai': '2026-10-01',
        'mahasiswa': {'nama': 'Sari', 'nim': '124', 'prodi': 'SI'},
        'progres_terkini': {'persentase': 0.5},
      });
      expect(halfPercent.progress, closeTo(0.005, 0.0001));

      final fullPercent = StudentModel.fromBimbinganJson({
        'bimbingan_id': 12,
        'status_bimbingan': 'selesai',
        'tanggal_mulai': '2026-10-01',
        'mahasiswa': {'nama': 'Andi', 'nim': '125', 'prodi': 'TI'},
        'progres_terkini': {'persentase': 100},
      });
      expect(fullPercent.progress, closeTo(1.0, 0.0001));
    });

    test('maps real email, meeting_count, task_count, and task_completed', () {
      final student = StudentModel.fromBimbinganJson({
        'bimbingan_id': 20,
        'status_bimbingan': 'aktif',
        'tanggal_mulai': '2026-10-01',
        'meeting_count': 4,
        'task_count': 6,
        'task_completed': 3,
        'mahasiswa': {
          'nama': 'Dina',
          'email': 'dina@kampus.ac.id',
          'nim': '22001',
          'prodi': 'Informatika',
          'angkatan': 2022,
        },
        'progres_terkini': {'persentase': 50},
      });

      expect(student.email, 'dina@kampus.ac.id');
      expect(student.meetingCount, 4);
      expect(student.taskCount, 6);
      expect(student.taskCompleted, 3);
      expect(student.progress, closeTo(0.5, 0.0001));
    });
  });

  group('ChatbotPage Wave 11 error handling (T-94)', () {
    testWidgets('uses ApiException.statusCode instead of substring matching and removes failed optimistic bubble',
        (WidgetTester tester) async {
      final fakeService = _FakeErrorChatbotService();

      await tester.pumpWidget(
        MaterialApp(
          home: ChatbotPage(service: fakeService),
        ),
      );

      // Message containing "429" failing with 500 should NOT trigger rate-limit banner
      fakeService.nextSendError = const ApiException('Server error 429 internal', statusCode: 500);
      await tester.enterText(find.byType(TextField), 'Kode error 429');
      await tester.tap(find.byTooltip('Kirim'));
      await tester.pumpAndSettle();

      expect(find.textContaining('Batas pesan harian tercapai'), findsNothing);
      expect(find.text('Coba Lagi'), findsOneWidget);

      // Actual HTTP 429 triggers rate-limit banner
      fakeService.nextSendError = const ApiException('Too many requests', statusCode: 429);
      await tester.tap(find.byTooltip('Kirim'));
      await tester.pumpAndSettle();

      expect(find.textContaining('Batas pesan harian tercapai'), findsOneWidget);

      // Actual HTTP 503 triggers circuit-breaker banner
      fakeService.nextSendError = const ApiException('Service unavailable', statusCode: 503);
      await tester.tap(find.byTooltip('Kirim'));
      await tester.pumpAndSettle();

      expect(find.textContaining('beban puncak sistem'), findsOneWidget);
    });
  });
}
