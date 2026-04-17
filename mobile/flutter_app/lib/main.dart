import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:permission_handler/permission_handler.dart';

void main() {
  runApp(const TrackerApp());
}

class TrackerApp extends StatefulWidget {
  const TrackerApp({super.key});

  @override
  State<TrackerApp> createState() => _TrackerAppState();
}

class _TrackerAppState extends State<TrackerApp> {
  final TextEditingController baseUrl =
      TextEditingController(text: 'http://192.168.1.105:8000');
  final TextEditingController apiKey =
      TextEditingController(text: 'mobile_loc_change_me_in_production');
  final TextEditingController vehicleId = TextEditingController(text: '1');
  final TextEditingController driverId = TextEditingController(text: '1');

  Timer? timer;
  String status = 'جاهز';
  Position? lastPos;

  @override
  void dispose() {
    timer?.cancel();
    baseUrl.dispose();
    apiKey.dispose();
    vehicleId.dispose();
    driverId.dispose();
    super.dispose();
  }

  Future<void> ensureLocationPermission() async {
    final p = await Permission.locationWhenInUse.request();
    if (!p.isGranted) {
      throw Exception('Location permission denied');
    }
  }

  Future<Position> readLocation() async {
    await ensureLocationPermission();
    final enabled = await Geolocator.isLocationServiceEnabled();
    if (!enabled) {
      throw Exception('Location service is disabled');
    }
    return await Geolocator.getCurrentPosition(desiredAccuracy: LocationAccuracy.high);
  }

  Future<void> sendLocation(Position pos) async {
    final uri = Uri.parse('${baseUrl.text.replaceAll(RegExp(r'/+$'), '')}/api/location');

    final body = {
      'vehicle_id': int.parse(vehicleId.text),
      'driver_id': int.parse(driverId.text),
      'latitude': pos.latitude,
      'longitude': pos.longitude,
      'recorded_at': DateTime.now().toIso8601String(),
    };

    final key = apiKey.text.trim();
    if (key.isEmpty) {
      throw Exception('أدخل مفتاح API (نفس MOBILE_LOCATION_API_KEY في السيرفر)');
    }

    final res = await http.post(
      uri,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Location-Key': key,
      },
      body: jsonEncode(body),
    );

    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw Exception('HTTP ${res.statusCode}: ${res.body}');
    }
  }

  void start() {
    timer?.cancel();
    status = 'يبدأ الإرسال كل 30 ثانية...';
    setState(() {});

    Future<void> tick() async {
      try {
        final pos = await readLocation();
        lastPos = pos;
        await sendLocation(pos);
        status = 'تم الإرسال: ${pos.latitude.toStringAsFixed(6)}, ${pos.longitude.toStringAsFixed(6)}';
      } catch (e) {
        status = 'خطأ: $e';
      }
      if (mounted) setState(() {});
    }

    tick();
    timer = Timer.periodic(const Duration(seconds: 30), (_) => tick());
  }

  void stop() {
    timer?.cancel();
    timer = null;
    status = 'متوقف';
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final running = timer != null;

    return MaterialApp(
      debugShowCheckedModeBanner: false,
      home: Scaffold(
        appBar: AppBar(title: const Text('تعقب المركبة')),
        body: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                controller: baseUrl,
                decoration: const InputDecoration(
                  labelText: 'عنوان السيرفر (IP الشبكة)',
                  hintText: 'http://192.168.x.x:8000',
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: apiKey,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'مفتاح API (X-Location-Key)',
                  hintText: 'نفس MOBILE_LOCATION_API_KEY في .env',
                ),
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: vehicleId,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'vehicle_id'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextField(
                      controller: driverId,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'driver_id'),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: running ? null : start,
                child: const Text('بدء الإرسال'),
              ),
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: running ? stop : null,
                child: const Text('إيقاف'),
              ),
              const SizedBox(height: 16),
              Text(status),
            ],
          ),
        ),
      ),
    );
  }
}

