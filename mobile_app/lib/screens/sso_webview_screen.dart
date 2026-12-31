import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

class SsoWebViewScreen extends StatefulWidget {
  final String initialUrl;
  final String callbackPrefix;

  const SsoWebViewScreen({
    super.key,
    required this.initialUrl,
    required this.callbackPrefix,
  });

  @override
  State<SsoWebViewScreen> createState() => _SsoWebViewScreenState();
}

class _SsoWebViewScreenState extends State<SsoWebViewScreen> {
  late final WebViewController _controller;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onPageStarted: (_) {
            if (mounted) setState(() => _loading = true);
          },
          onPageFinished: (_) {
            if (mounted) setState(() => _loading = false);
          },
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            if (uri != null &&
                (request.url.contains('/sso/callback') ||
                    (widget.callbackPrefix.isNotEmpty &&
                        request.url.startsWith(widget.callbackPrefix)))) {
              final token = uri.queryParameters['token'];
              if (token != null && token.isNotEmpty) {
                Navigator.of(context).pop({
                  'token': token,
                  'issuer': uri.queryParameters['issuer'] ?? '',
                });
                return NavigationDecision.prevent;
              }
            }
            return NavigationDecision.navigate;
          },
        ),
      )
      ..loadRequest(Uri.parse(widget.initialUrl));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Login SSO IHI')),
      body: Stack(
        children: [
          WebViewWidget(controller: _controller),
          if (_loading) const LinearProgressIndicator(),
        ],
      ),
    );
  }
}
