import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/models/dispatch.dart';
import 'package:reskyo_mobile_app/models/response_guidance.dart';

void main() {
  test('parses the guidance attached to a dispatch', () {
    final dispatch = Dispatch.fromJson({
      'id': 7,
      'incident_id': 41,
      'status': 'assigned',
      'incident': {'id': 41},
      'guidance': {
        'type': 'fire',
        'label': 'Fire',
        'equipment': ['Fire extinguisher', 'Gloves'],
        'safety': ['Approach from upwind.'],
        'ai_notes': 'Smoke on the second floor.',
        'ai_provider': 'openai',
        'disclaimer': 'Advisory only — the responder decides what to bring.',
      },
    });

    expect(dispatch.guidance, isNotNull);
    expect(dispatch.guidance!.type, 'fire');
    expect(dispatch.guidance!.label, 'Fire');
    expect(dispatch.guidance!.equipment, ['Fire extinguisher', 'Gloves']);
    expect(dispatch.guidance!.safety, ['Approach from upwind.']);
    expect(dispatch.guidance!.hasAiNote, isTrue);
    expect(dispatch.guidance!.aiSourceLabel, 'AI model');
  });

  test('guidance without a scene note still exposes the checklist', () {
    const guidance = ResponseGuidance(
      type: 'medical-emergency',
      label: 'Medical Emergency',
      equipment: ['First aid kit'],
      safety: ['Check breathing.'],
    );

    expect(guidance.hasAiNote, isFalse);
    expect(guidance.aiSourceLabel, isNull);
    expect(guidance.equipment, isNotEmpty);
  });

  test('a dispatch without guidance parses to null', () {
    final dispatch = Dispatch.fromJson({
      'id': 8,
      'incident_id': 42,
      'status': 'assigned',
    });

    expect(dispatch.guidance, isNull);
  });

  test('empty AI notes are treated as absent', () {
    final guidance = ResponseGuidance.fromJson({
      'type': 'other',
      'label': 'Other',
      'equipment': <String>[],
      'safety': <String>[],
      'ai_notes': '   ',
      'ai_provider': null,
    });

    expect(guidance.hasAiNote, isFalse);
    expect(guidance.aiSourceLabel, isNull);
    expect(guidance.equipment, isEmpty);
  });
}
