// Fungsi bersama untuk kiosk dan pendaftaran wajah
const FaceCamera = {
    async start(video) {
        await faceapi.nets.tinyFaceDetector.loadFromUri('/models');
        await faceapi.nets.faceLandmark68Net.loadFromUri('/models');
        await faceapi.nets.faceRecognitionNet.loadFromUri('/models');

        if (!navigator.mediaDevices) {
            throw new Error('Kamera hanya bisa dipakai lewat localhost atau HTTPS.');
        }
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        await video.play();
    },

    detect(video, withDescriptor = false) {
        const task = faceapi
            .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320 }))
            .withFaceLandmarks();

        return withDescriptor ? task.withFaceDescriptor() : task;
    },

    // Posisi hidung di antara kedua sisi rahang: 0.5 = menghadap depan,
    // makin besar = menoleh ke kiri, makin kecil = menoleh ke kanan (dilihat dari orangnya)
    yaw(landmarks) {
        const p = landmarks.positions;
        return (p[30].x - p[0].x) / (p[16].x - p[0].x);
    },

    // Foto JPEG dari frame kamera saat ini
    snapshot(video) {
        const canvas = document.createElement('canvas');
        canvas.width = 480;
        canvas.height = Math.round(480 * video.videoHeight / video.videoWidth);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.85);
    },

    // Koordinat perangkat, atau {} jika ditolak / tidak tersedia
    location: () => new Promise((resolve) => {
        if (!navigator.geolocation) return resolve({});
        navigator.geolocation.getCurrentPosition(
            (p) => resolve({ latitude: p.coords.latitude, longitude: p.coords.longitude }),
            () => resolve({}),
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 },
        );
    }),

    csrf: () => document.querySelector('meta[name=csrf-token]').content,

    sleep: (ms) => new Promise((resolve) => setTimeout(resolve, ms)),
};
