# Hybrid 3D Map Assets (MBG SmartWaste)

Direktori ini menggunakan **Hybrid 3D Map Pipeline**:
- `/models/mbg-van.glb` — Aset 3D eksternal (Tripo 3D) untuk armada pengiriman MBG yang dimuat oleh `ThreeAssetLayer.js` melalui `GLTFLoader` lengkap dengan *Auto-Normalize, Grounding & Alignment Pipeline*.
- **Bangunan SPPG & Sekolah** — Menggunakan model arsitektur 3D prosedural murni berbasis Three.js + `THREE.CanvasTexture` di memori (tanpa file `.glb` eksternal dan nol request jaringan tambahan).
