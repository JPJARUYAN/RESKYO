/// Responder guidance attached to a dispatch: the equipment checklist and
/// safety reminders (rule based on the incident type) plus an optional AI
/// scene note. The checklist is advisory — the responder still decides.
class ResponseGuidance {
  const ResponseGuidance({
    required this.type,
    required this.label,
    required this.equipment,
    required this.safety,
    this.aiNotes,
    this.aiProvider,
    this.disclaimer = 'Advisory only — the responder decides what to bring.',
  });

  final String type;
  final String label;
  final List<String> equipment;
  final List<String> safety;
  final String? aiNotes;
  final String? aiProvider;
  final String disclaimer;

  bool get hasAiNote => aiNotes != null && aiNotes!.trim().isNotEmpty;

  /// Human label for where the scene note came from.
  String? get aiSourceLabel {
    if (!hasAiNote) return null;
    return aiProvider == 'openai' ? 'AI model' : 'Local model';
  }

  factory ResponseGuidance.fromJson(Map<String, dynamic> json) {
    List<String> strings(Object? value) =>
        (value as List<dynamic>? ?? []).map((e) => e.toString()).toList();

    String? optional(Object? value) {
      final text = value?.toString();
      return (text == null || text.trim().isEmpty) ? null : text;
    }

    return ResponseGuidance(
      type: (json['type'] as String?) ?? 'other',
      label: (json['label'] as String?) ?? 'Incident',
      equipment: strings(json['equipment']),
      safety: strings(json['safety']),
      aiNotes: optional(json['ai_notes']),
      aiProvider: optional(json['ai_provider']),
      disclaimer: (json['disclaimer'] as String?) ??
          'Advisory only — the responder decides what to bring.',
    );
  }
}
