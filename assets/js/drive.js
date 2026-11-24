import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const stage = document.getElementById('drive-stage');
const canvas = document.getElementById('drive-canvas');
const loading = document.getElementById('drive-loading');
const loadingDetail = document.getElementById('drive-loading-detail');
const loadingProgress = document.getElementById('drive-loading-progress');
const errorPanel = document.getElementById('drive-error');
const speedDisplay = document.getElementById('drive-speed');
const driftDisplay = document.getElementById('drive-drift');
const keys = new Set();

const scene = new THREE.Scene();
scene.background = new THREE.Color(0xb8c8cc);
scene.fog = new THREE.Fog(0xb8c8cc, 110, 280);

const camera = new THREE.PerspectiveCamera(56, 1, 0.1, 500);
const renderer = new THREE.WebGLRenderer({
    canvas,
    antialias: window.devicePixelRatio < 1.5,
    powerPreference: 'high-performance',
});
renderer.outputColorSpace = THREE.SRGBColorSpace;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.18;
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));

scene.add(new THREE.HemisphereLight(0xf0f5f4, 0x65745d, 2.25));
const sun = new THREE.DirectionalLight(0xfff2df, 2.7);
sun.position.set(-30, 60, 35);
scene.add(sun);

const ground = new THREE.Mesh(
    new THREE.PlaneGeometry(700, 700),
    new THREE.MeshStandardMaterial({ color: 0x78866f, roughness: 1 }),
);
ground.rotation.x = -Math.PI / 2;
ground.position.y = -0.12;
scene.add(ground);

const roadWidth = 14;
const wallOffset = roadWidth / 2 + 1.1;
const wallThickness = 0.72;
const routePoints = [
    [-12, -38], [7, -38], [18, -35], [27, -28], [33, -18],
    [34, -8], [29, 0], [38, 8], [38, 22], [30, 32],
    [20, 38], [10, 34], [0, 38], [-13, 38], [-24, 34],
    [-32, 27], [-38, 16], [-34, 7], [-42, -2], [-40, -15],
    [-35, -27], [-25, -36],
];
const route = new THREE.CatmullRomCurve3(
    routePoints.map(([x, z]) => new THREE.Vector3(x, 0, z)),
    true,
    'centripetal',
);
const sampleCount = 520;
const routeSamples = Array.from({ length: sampleCount }, (_, i) => {
    const t = i / sampleCount;
    const point = route.getPointAt(t);
    const tangent = route.getTangentAt(t).normalize();
    const side = new THREE.Vector3(tangent.z, 0, -tangent.x).normalize();
    return { t, point, tangent, side };
});

function makeRoad() {
    const positions = [];
    const indices = [];
    for (const { point, side } of routeSamples) {
        const edge = side.clone().multiplyScalar(roadWidth / 2);
        positions.push(point.x - edge.x, point.y + 0.015, point.z - edge.z);
        positions.push(point.x + edge.x, point.y + 0.015, point.z + edge.z);
    }
    for (let i = 0; i < sampleCount; i++) {
        const next = (i + 1) % sampleCount;
        const a = i * 2;
        const b = a + 1;
        const c = next * 2;
        const d = c + 1;
        indices.push(a, c, b, b, c, d);
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    const mesh = new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({
        color: 0x292d30,
        roughness: 0.94,
        side: THREE.DoubleSide,
    }));
    mesh.receiveShadow = true;
    scene.add(mesh);

    const wallGeometry = new THREE.BoxGeometry(wallThickness, 1.15, 5.1);
    const wallMaterial = new THREE.MeshStandardMaterial({ color: 0xf0f0eb, roughness: 0.82 });
    const wallStep = 9;
    const wallCount = Math.floor(sampleCount / wallStep);
    for (const sign of [-1, 1]) {
        const wall = new THREE.InstancedMesh(wallGeometry, wallMaterial, wallCount);
        const transform = new THREE.Object3D();
        for (let i = 0; i < wallCount; i++) {
            const { point, tangent, side } = routeSamples[(i * wallStep) % sampleCount];
            transform.position.set(
                point.x + side.x * sign * wallOffset,
                0.575,
                point.z + side.z * sign * wallOffset,
            );
            transform.rotation.set(0, Math.atan2(tangent.x, tangent.z), 0);
            transform.updateMatrix();
            wall.setMatrixAt(i, transform.matrix);
            wall.setColorAt(i, i % 8 === 0 ? new THREE.Color(0xe10600) : new THREE.Color(0xd6d9d5));
        }
        wall.instanceMatrix.needsUpdate = true;
        scene.add(wall);
    }

}

makeRoad();

function makeScenery() {
    const treeStep = 26;
    const treesPerSide = Math.floor(sampleCount / treeStep);
    const treeCount = treesPerSide * 2;
    const trunks = new THREE.InstancedMesh(
        new THREE.CylinderGeometry(0.16, 0.24, 1.4, 5),
        new THREE.MeshStandardMaterial({ color: 0x665346, roughness: 1 }),
        treeCount,
    );
    const crowns = new THREE.InstancedMesh(
        new THREE.ConeGeometry(1.25, 2.7, 6),
        new THREE.MeshStandardMaterial({ color: 0x3d6248, roughness: 1 }),
        treeCount,
    );
    const dummy = new THREE.Object3D();
    let index = 0;
    for (let i = 0; i < treesPerSide; i++) {
        const { point, side } = routeSamples[(i * treeStep + 8) % sampleCount];
        for (const sign of [-1, 1]) {
            const variation = 0.82 + (i % 4) * 0.09;
            const offset = roadWidth / 2 + 8 + (i % 3) * 1.4;
            const x = point.x + side.x * sign * offset;
            const z = point.z + side.z * sign * offset;
            dummy.position.set(x, 0.7 * variation, z);
            dummy.scale.set(variation, variation, variation);
            dummy.rotation.y = (i % 5) * 0.18;
            dummy.updateMatrix();
            trunks.setMatrixAt(index, dummy.matrix);
            dummy.position.y = 2.2 * variation;
            dummy.scale.set(variation, variation, variation);
            dummy.updateMatrix();
            crowns.setMatrixAt(index, dummy.matrix);
            crowns.setColorAt(index, new THREE.Color(i % 3 === 0 ? 0x557451 : 0x3d6248));
            index++;
        }
    }
    trunks.instanceMatrix.needsUpdate = true;
    crowns.instanceMatrix.needsUpdate = true;
    scene.add(trunks, crowns);

    const stand = new THREE.Group();
    const baseMaterial = new THREE.MeshStandardMaterial({ color: 0x58666a, roughness: 0.9 });
    const seatMaterial = new THREE.MeshStandardMaterial({ color: 0xd4d8d3, roughness: 0.8 });
    const roofMaterial = new THREE.MeshStandardMaterial({ color: 0x303b40, roughness: 0.85 });
    const base = new THREE.Mesh(new THREE.BoxGeometry(35, 0.55, 8), baseMaterial);
    base.position.set(-23, 0.28, 53);
    stand.add(base);
    for (let row = 0; row < 4; row++) {
        const seats = new THREE.Mesh(new THREE.BoxGeometry(33, 0.38, 1.15), seatMaterial);
        seats.position.set(-23, 0.72 + row * 0.62, 49.5 + row * 1.25);
        stand.add(seats);
    }
    for (const x of [-39, -7]) {
        const support = new THREE.Mesh(new THREE.BoxGeometry(0.45, 4.4, 0.45), baseMaterial);
        support.position.set(x, 2.2, 53.5);
        stand.add(support);
    }
    const roof = new THREE.Mesh(new THREE.BoxGeometry(36, 0.38, 9), roofMaterial);
    roof.position.set(-23, 4.7, 53.5);
    stand.add(roof);
    scene.add(stand);
}

makeScenery();

let car = null;
let carHalfWidth = 0.9;
let velocityX = 0;
let velocityZ = 0;
let heading = 0;
let lapNumber = 1;
let lapStartedAt = null;
let previousRouteProgress = null;
const clock = new THREE.Clock();
const forward = new THREE.Vector3();
const right = new THREE.Vector3();
const cameraTarget = new THREE.Vector3();
const cameraPosition = new THREE.Vector3();
const carPosition = new THREE.Vector3();
const lapNumberDisplay = document.getElementById('drive-lap-number');
const lapTimeDisplay = document.getElementById('drive-lap-time');
const lastLapDisplay = document.getElementById('drive-last-lap');

function formatLapTime(milliseconds) {
    if (!Number.isFinite(milliseconds)) return '--:--.---';
    const minutes = Math.floor(milliseconds / 60000);
    const seconds = Math.floor((milliseconds % 60000) / 1000);
    const millis = Math.floor(milliseconds % 1000);
    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}.${String(millis).padStart(3, '0')}`;
}

function updateLapTimer(routeIndex, speedAlongTrack, now) {
    const progress = routeIndex / sampleCount;
    if (lapStartedAt === null) {
        if (speedAlongTrack > 2) lapStartedAt = now;
        previousRouteProgress = progress;
    } else {
        if (previousRouteProgress !== null && previousRouteProgress > 0.9 && progress < 0.1 && speedAlongTrack > 2) {
            const lastLapMs = now - lapStartedAt;
            lapNumber++;
            lapStartedAt = now;
            lastLapDisplay.textContent = formatLapTime(lastLapMs);
        }
        previousRouteProgress = progress;
    }
    lapNumberDisplay.textContent = String(lapNumber).padStart(2, '0');
    lapTimeDisplay.textContent = lapStartedAt === null ? '--:--.---' : formatLapTime(now - lapStartedAt);
}

function resetCar() {
    const start = routeSamples[0];
    velocityX = 0;
    velocityZ = 0;
    heading = Math.atan2(start.tangent.x, start.tangent.z);
    lapNumber = 1;
    lapStartedAt = null;
    previousRouteProgress = null;
    lapNumberDisplay.textContent = '01';
    lapTimeDisplay.textContent = '--:--.---';
    lastLapDisplay.textContent = '--:--.---';
    if (!car) return;
    car.position.set(start.point.x, 0, start.point.z);
    car.rotation.set(0, heading, 0);
}

function resolveTrackCollision() {
    if (!car) return 0;
    let nearest = routeSamples[0];
    let nearestIndex = 0;
    let nearestDistance = Infinity;
    for (let i = 0; i < routeSamples.length; i++) {
        const sample = routeSamples[i];
        const dx = car.position.x - sample.point.x;
        const dz = car.position.z - sample.point.z;
        const distance = dx * dx + dz * dz;
        if (distance < nearestDistance) {
            nearestDistance = distance;
            nearest = sample;
            nearestIndex = i;
        }
    }

    const offset = (car.position.x - nearest.point.x) * nearest.side.x
        + (car.position.z - nearest.point.z) * nearest.side.z;
    const limit = wallOffset - wallThickness / 2 - carHalfWidth;
    car.position.y = nearest.point.y;
    if (Math.abs(offset) <= limit) return nearestIndex;

    const direction = Math.sign(offset);
    const normalX = nearest.side.x * direction;
    const normalZ = nearest.side.z * direction;
    car.position.x = nearest.point.x + normalX * limit;
    car.position.z = nearest.point.z + normalZ * limit;

    const impactSpeed = velocityX * normalX + velocityZ * normalZ;
    if (impactSpeed > 0) {
        velocityX = (velocityX - normalX * impactSpeed * 1.35) * 0.72;
        velocityZ = (velocityZ - normalZ * impactSpeed * 1.35) * 0.72;
    }
    return nearestIndex;
}

function showLoadError(message) {
    loading.hidden = true;
    errorPanel.textContent = message;
    errorPanel.hidden = false;
}

try {
    const loader = new GLTFLoader();
    const modelUrl = new URL('../models/mclaren_mp45_1k.glb', import.meta.url).href;
    loader.load(modelUrl, (gltf) => {
        const model = gltf.scene;
        model.updateMatrixWorld(true);
        const bounds = new THREE.Box3().setFromObject(model);
        const size = bounds.getSize(new THREE.Vector3());
        const center = bounds.getCenter(new THREE.Vector3());
        const scale = 3.7 / Math.max(size.z, size.x);
        carHalfWidth = size.x * scale / 2;
        model.scale.setScalar(scale);
        model.position.set(-center.x * scale, -bounds.min.y * scale, -center.z * scale);
        model.traverse((object) => {
            if (object.isMesh) {
                object.castShadow = true;
                object.receiveShadow = true;
                if (object.material) object.material.side = THREE.DoubleSide;
            }
        });
        car = new THREE.Group();
        car.add(model);
        scene.add(car);
        resetCar();
        loading.hidden = true;
        stage.focus({ preventScroll: true });
    }, (event) => {
        if (event.total > 0) {
            const percent = Math.round((event.loaded / event.total) * 100);
            loadingDetail.textContent = `A carregar modelo 3D… ${percent}%`;
            loadingProgress.style.width = `${percent}%`;
        }
    }, () => showLoadError('Não consegui carregar o modelo 3D. Confirma que o ficheiro está em assets/models e atualiza a página.'));
} catch (error) {
    showLoadError('Este navegador não conseguiu iniciar o modo 3D. Experimenta abrir a página no Chrome ou Edge.');
}

function resize() {
    const width = Math.max(1, stage.clientWidth);
    const height = Math.max(1, stage.clientHeight);
    camera.aspect = width / height;
    camera.fov = width < 640 ? 63 : 56;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
}
new ResizeObserver(resize).observe(stage);
resize();

const controls = new Set([
    'KeyW', 'KeyA', 'KeyS', 'KeyD', 'ArrowUp', 'ArrowLeft', 'ArrowDown', 'ArrowRight', 'Space',
]);
window.addEventListener('keydown', (event) => {
    if (!controls.has(event.code)) return;
    event.preventDefault();
    keys.add(event.code);
});
window.addEventListener('keyup', (event) => keys.delete(event.code));
window.addEventListener('blur', () => keys.clear());

const touchKeyMap = { w: 'KeyW', a: 'KeyA', s: 'KeyS', d: 'KeyD', space: 'Space' };
document.querySelectorAll('[data-drive-key]').forEach((button) => {
    const code = touchKeyMap[button.dataset.driveKey];
    if (!code) return;
    button.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        button.setPointerCapture(event.pointerId);
        keys.add(code);
        button.classList.add('is-held');
    });
    const release = () => {
        keys.delete(code);
        button.classList.remove('is-held');
    };
    button.addEventListener('pointerup', release);
    button.addEventListener('pointercancel', release);
    button.addEventListener('lostpointercapture', release);
});

document.getElementById('drive-reset').addEventListener('click', resetCar);

function animate() {
    const dt = Math.min(clock.getDelta(), 0.04);
    const throttle = keys.has('KeyW') || keys.has('ArrowUp');
    const brake = keys.has('KeyS') || keys.has('ArrowDown');
    const steer = Number(keys.has('KeyA') || keys.has('ArrowLeft')) - Number(keys.has('KeyD') || keys.has('ArrowRight'));
    const drifting = keys.has('Space') && Math.hypot(velocityX, velocityZ) > 7;

    if (car) {
        forward.set(Math.sin(heading), 0, Math.cos(heading));
        right.set(Math.cos(heading), 0, -Math.sin(heading));
        let longitudinal = velocityX * forward.x + velocityZ * forward.z;
        let lateral = velocityX * right.x + velocityZ * right.z;

        if (throttle && !brake) longitudinal += 19 * dt;
        else if (brake && !throttle) longitudinal -= 19 * dt;
        else if (throttle && brake) longitudinal *= Math.exp(-5 * dt);
        else longitudinal *= Math.exp(-0.32 * dt);
        longitudinal = THREE.MathUtils.clamp(longitudinal, -14, 48);

        const speedFactor = Math.min(Math.abs(longitudinal) / 28, 1);
        heading += steer * (0.25 + speedFactor * 1.45) * dt * (longitudinal < -0.5 ? -1 : 1) * (drifting ? 1.28 : 1);
        lateral += steer * longitudinal * dt * (drifting ? 0.82 : 0.12);
        lateral *= Math.exp(-dt * (drifting ? 0.72 : 6.2));

        forward.set(Math.sin(heading), 0, Math.cos(heading));
        right.set(Math.cos(heading), 0, -Math.sin(heading));
        velocityX = forward.x * longitudinal + right.x * lateral;
        velocityZ = forward.z * longitudinal + right.z * lateral;
        car.position.x += velocityX * dt;
        car.position.z += velocityZ * dt;
        const routeIndex = resolveTrackCollision();
        car.rotation.y = heading;

        forward.set(Math.sin(heading), 0, Math.cos(heading));
        cameraPosition.copy(car.position).addScaledVector(forward, -9.5);
        cameraPosition.y += 4.1 + Math.min(Math.abs(longitudinal) * 0.045, 1.5);
        cameraTarget.copy(car.position).addScaledVector(forward, 4.5);
        cameraTarget.y += 0.95;
        camera.position.lerp(cameraPosition, 1 - Math.exp(-dt * 4.1));
        camera.lookAt(cameraTarget);

        const speed = Math.round(Math.hypot(velocityX, velocityZ) * 3.6);
        speedDisplay.textContent = String(speed).padStart(2, '0');
        driftDisplay.hidden = !drifting;
        const routeSample = routeSamples[routeIndex];
        const speedAlongTrack = velocityX * routeSample.tangent.x + velocityZ * routeSample.tangent.z;
        updateLapTimer(routeIndex, speedAlongTrack, performance.now());
    }

    renderer.render(scene, camera);
    requestAnimationFrame(animate);
}
requestAnimationFrame(animate);
