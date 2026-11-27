import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/services/sms_fallback_service.dart';

void main() {
  const number = '+639171234567';

  SmsFallbackService service({SmsLauncher? launcher}) => SmsFallbackService(
        gatewayNumber: number,
        launcher: launcher,
      );

  test('builds the structured payload the inbound gateway parses', () {
    final body = service().buildBody(
      typeSlug: 'fire',
      latitude: 6.093,
      longitude: 125.174,
      clientReference: 'a1b2c3d4-0000-0000-0000-000000000123',
      description: 'Fire near the market',
    );

    expect(
      body,
      'RESKYO|fire|6.09300|125.17400|'
      'a1b2c3d4-0000-0000-0000-000000000123|Fire near the market',
    );
  });

  test('sanitises pipes, newlines and long descriptions', () {
    final body = service().buildBody(
      typeSlug: 'medical-emergency',
      latitude: 6.1,
      longitude: 125.2,
      clientReference: 'ref-1',
      description: 'Line one\nLine | two ${'x' * 200}',
    );

    expect(body.split('|'), hasLength(6));
    expect(body, contains('Line one Line / two'));
    expect(body, isNot(contains('\n')));

    final description = body.split('|').last;
    expect(description.length, lessThanOrEqualTo(SmsFallbackService.maxDescriptionLength));
  });

  test('builds an sms: uri addressed to the gateway number', () {
    final uri = service().buildUri(
      typeSlug: 'fire',
      latitude: 6.093,
      longitude: 125.174,
      clientReference: 'ref-1',
      description: 'Fire near the market',
    );

    expect(uri.scheme, 'sms');
    expect(uri.path, number);
    expect(uri.queryParameters['body'], startsWith('RESKYO|fire|'));
    expect(uri.queryParameters['body'], contains('|ref-1|Fire near the market'));
  });

  test('send opens the composer through the injected launcher', () async {
    Uri? launched;

    final result = await service(launcher: (uri) async {
      launched = uri;
      return true;
    }).send(
      typeSlug: 'fire',
      latitude: 6.093,
      longitude: 125.174,
      clientReference: 'ref-1',
      description: 'Fire near the market',
    );

    expect(result, isTrue);
    expect(launched, isNotNull);
    expect(launched!.scheme, 'sms');
  });

  test('send reports failure when the launcher refuses', () async {
    final result = await service(launcher: (_) async => false).send(
      typeSlug: 'fire',
      latitude: 6.093,
      longitude: 125.174,
      clientReference: 'ref-1',
      description: 'Fire near the market',
    );

    expect(result, isFalse);
  });

  test('an unconfigured gateway number never launches the composer', () async {
    var called = false;
    final sms = SmsFallbackService(
      gatewayNumber: '',
      launcher: (_) async {
        called = true;
        return true;
      },
    );

    expect(sms.isConfigured, isFalse);
    expect(
      await sms.send(
        typeSlug: 'fire',
        latitude: 6.093,
        longitude: 125.174,
        clientReference: 'ref-1',
        description: 'Fire near the market',
      ),
      isFalse,
    );
    expect(called, isFalse);
  });
}
