import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../models/community_model.dart';
import '../providers/auth_provider.dart';

class CreateDiscussionScreen extends StatefulWidget {
  final int? initialCommunityId;

  const CreateDiscussionScreen({super.key, this.initialCommunityId});

  @override
  State<CreateDiscussionScreen> createState() => _CreateDiscussionScreenState();
}

class _CreateDiscussionScreenState extends State<CreateDiscussionScreen> {
  final _formKey = GlobalKey<FormState>();
  final _titleCtrl = TextEditingController();
  final _contentCtrl = TextEditingController();
  final _pollQuestionCtrl = TextEditingController();
  final List<TextEditingController> _pollOptionCtrls = [
    TextEditingController(),
    TextEditingController(),
  ];

  List<CommunityModel> _communities = [];
  int? _selectedCommunityId;
  bool _showPoll = false;
  final List<File> _images = [];
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _selectedCommunityId = widget.initialCommunityId;
    _loadCommunities();
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _contentCtrl.dispose();
    _pollQuestionCtrl.dispose();
    for (final c in _pollOptionCtrls) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _loadCommunities() async {
    try {
      final res = await context.read<AuthProvider>().api.get('/communities');
      final list = (res['data'] as List? ?? [])
          .map((e) => CommunityModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
      if (mounted) setState(() => _communities = list);
    } catch (_) {}
  }

  Future<void> _pickImages() async {
    final picker = ImagePicker();
    final picked = await picker.pickMultiImage(imageQuality: 80);
    if (picked.isNotEmpty && mounted) {
      setState(() {
        _images.addAll(picked.take(4 - _images.length).map((e) => File(e.path)));
      });
    }
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _submitting = true);
    try {
      final api = context.read<AuthProvider>().api;
      final fields = <String, String>{
        'title': _titleCtrl.text.trim(),
        'content': _contentCtrl.text.trim(),
        if (_selectedCommunityId != null) 'community_id': '$_selectedCommunityId',
        if (_showPoll && _pollQuestionCtrl.text.trim().isNotEmpty)
          'poll_question': _pollQuestionCtrl.text.trim(),
      };

      final pollOpts = _showPoll
          ? _pollOptionCtrls.map((c) => c.text.trim()).where((s) => s.isNotEmpty).toList()
          : <String>[];

      await api.postMultipart(
        '/discussions',
        fields: fields,
        arrayFieldName: pollOpts.length >= 2 ? 'poll_options' : null,
        arrayFieldNameAndValues: pollOpts,
        images: _images,
      );

      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Buat Topik Diskusi'),
        actions: [
          TextButton(
            onPressed: _submitting ? null : _submit,
            child: _submitting
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Text('Publikasikan', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              DropdownButtonFormField<int?>(
                value: _selectedCommunityId,
                decoration: const InputDecoration(
                  labelText: 'Komunitas (Opsional)',
                  border: OutlineInputBorder(),
                ),
                items: [
                  const DropdownMenuItem<int?>(value: null, child: Text('Umum (Tanpa Komunitas)')),
                  ..._communities.map(
                    (c) => DropdownMenuItem<int?>(value: c.id, child: Text(c.name)),
                  ),
                ],
                onChanged: (v) => setState(() => _selectedCommunityId = v),
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: _titleCtrl,
                decoration: const InputDecoration(
                  labelText: 'Judul Topik',
                  border: OutlineInputBorder(),
                ),
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Judul topik wajib diisi' : null,
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: _contentCtrl,
                maxLines: 6,
                decoration: const InputDecoration(
                  labelText: 'Isi Diskusi (dukung #hashtag dan @mention)',
                  alignLabelWithHint: true,
                  border: OutlineInputBorder(),
                ),
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Isi diskusi wajib diisi' : null,
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  OutlinedButton.icon(
                    onPressed: _images.length >= 4 ? null : _pickImages,
                    icon: const Icon(Icons.photo_library_outlined),
                    label: Text('Foto (${_images.length}/4)'),
                  ),
                  const SizedBox(width: 10),
                  OutlinedButton.icon(
                    onPressed: () => setState(() => _showPoll = !_showPoll),
                    icon: const Icon(Icons.poll_outlined),
                    label: Text(_showPoll ? 'Hapus Polling' : 'Tambah Polling'),
                  ),
                ],
              ),
              if (_images.isNotEmpty) ...[
                const SizedBox(height: 10),
                SizedBox(
                  height: 84,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: _images.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 8),
                    itemBuilder: (_, i) => Stack(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: Image.file(_images[i], width: 84, height: 84, fit: BoxFit.cover),
                        ),
                        Positioned(
                          top: 2,
                          right: 2,
                          child: CircleAvatar(
                            radius: 12,
                            backgroundColor: Colors.black54,
                            child: IconButton(
                              padding: EdgeInsets.zero,
                              icon: const Icon(Icons.close, size: 14, color: Colors.white),
                              onPressed: () => setState(() => _images.removeAt(i)),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
              if (_showPoll) ...[
                const SizedBox(height: 14),
                TextField(
                  controller: _pollQuestionCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Pertanyaan Polling',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 8),
                ...List.generate(
                  _pollOptionCtrls.length,
                  (i) => Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: TextField(
                      controller: _pollOptionCtrls[i],
                      decoration: InputDecoration(
                        labelText: 'Opsi ${i + 1}',
                        border: const OutlineInputBorder(),
                      ),
                    ),
                  ),
                ),
                if (_pollOptionCtrls.length < 4)
                  TextButton.icon(
                    onPressed: () =>
                        setState(() => _pollOptionCtrls.add(TextEditingController())),
                    icon: const Icon(Icons.add),
                    label: const Text('Tambah Opsi'),
                  ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
