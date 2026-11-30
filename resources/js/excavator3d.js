import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

const STATUS_COLORS = {
  ON: 0x22c55e,
  IDLE: 0xf59e0b,
  OFF: 0xef4444,
};

function statusColor(status, hasAlert) {
  if (hasAlert) return 0xef4444;
  return STATUS_COLORS[status] || 0x94a3b8;
}

function disposeObject(obj) {
  obj.traverse((child) => {
    if (child.geometry) child.geometry.dispose();
    if (child.material) {
      const mats = Array.isArray(child.material) ? child.material : [child.material];
      mats.forEach((m) => {
        for (const k of Object.keys(m)) {
          if (m[k] && typeof m[k].dispose === 'function') m[k].dispose();
        }
        m.dispose();
      });
    }
  });
}

function buildProceduralExcavator() {
  const root = new THREE.Group();
  root.name = 'ExcavatorRoot';

  const mats = {
    body: new THREE.MeshStandardMaterial({ color: 0xf59e0b, metalness: 0.35, roughness: 0.45 }),
    dark: new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.55, roughness: 0.55 }),
    track: new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.4, roughness: 0.85 }),
    cabin: new THREE.MeshStandardMaterial({ color: 0x93c5fd, metalness: 0.1, roughness: 0.15, transparent: true, opacity: 0.35 }),
    piston: new THREE.MeshStandardMaterial({ color: 0xcbd5e1, metalness: 0.8, roughness: 0.25 }),
    accent: new THREE.MeshStandardMaterial({ color: 0x22c55e, emissive: 0x22c55e, emissiveIntensity: 0.6, metalness: 0.2, roughness: 0.4 }),
    tank: new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.5, roughness: 0.5 }),
  };

  // Undercarriage / tracks
  const under = new THREE.Group();
  under.name = 'undercarriage';
  const base = new THREE.Mesh(new THREE.BoxGeometry(2.8, 0.35, 1.9), mats.dark);
  base.position.y = 0.35;
  base.castShadow = true; base.receiveShadow = true;
  under.add(base);

  [-0.72, 0.72].forEach((z) => {
    const track = new THREE.Group();
    const frame = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.45, 0.55), mats.track);
    frame.position.set(0, 0.22, z);
    frame.castShadow = true; frame.receiveShadow = true;
    track.add(frame);
    const top = new THREE.Mesh(new THREE.BoxGeometry(2.7, 0.12, 0.58), mats.dark);
    top.position.set(0, 0.5, z);
    top.castShadow = true;
    track.add(top);
    [-1.25, -0.62, 0, 0.62, 1.25].forEach((x, i) => {
      const r = i === 0 || i === 4 ? 0.24 : 0.17;
      const wheel = new THREE.Mesh(new THREE.CylinderGeometry(r, r, 0.62, 16), mats.dark);
      wheel.rotation.x = Math.PI / 2;
      wheel.position.set(x, r + 0.05, z);
      wheel.castShadow = true;
      track.add(wheel);
      const hub = new THREE.Mesh(new THREE.CylinderGeometry(r * 0.45, r * 0.45, 0.66, 12), mats.piston);
      hub.rotation.x = Math.PI / 2;
      hub.position.copy(wheel.position);
      track.add(hub);
    });
    under.add(track);
  });
  root.add(under);

  // Upper body pivot
  const upper = new THREE.Group();
  upper.name = 'upper';
  upper.position.y = 0.55;
  root.add(upper);

  const platform = new THREE.Mesh(new THREE.CylinderGeometry(1.05, 1.15, 0.25, 24), mats.dark);
  platform.position.y = 0.12;
  platform.castShadow = true; platform.receiveShadow = true;
  upper.add(platform);

  const body = new THREE.Mesh(new THREE.BoxGeometry(2.1, 0.85, 1.65), mats.body);
  body.position.set(-0.25, 0.68, 0);
  body.castShadow = true; body.receiveShadow = true;
  upper.add(body);

  const counter = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.7, 1.45), mats.body);
  counter.position.set(-1.25, 0.72, 0);
  counter.castShadow = true; counter.receiveShadow = true;
  upper.add(counter);

  const engineTop = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.18, 1.2), mats.dark);
  engineTop.position.set(-0.7, 1.18, 0);
  engineTop.castShadow = true;
  upper.add(engineTop);

  // Cabin
  const cabin = new THREE.Group();
  cabin.position.set(0.45, 0.62, -0.05);
  const cabinFrame = new THREE.Mesh(new THREE.BoxGeometry(0.85, 1.05, 0.9), mats.body);
  cabinFrame.position.y = 0.52;
  cabinFrame.castShadow = true;
  cabin.add(cabinFrame);
  const glass = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.62, 0.78), mats.cabin);
  glass.position.set(0.03, 0.72, 0);
  cabin.add(glass);
  const roof = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.1, 0.96), mats.dark);
  roof.position.y = 1.1;
  roof.castShadow = true;
  cabin.add(roof);
  upper.add(cabin);

  // Fuel tank / sensor area (highlight target)
  const tank = new THREE.Mesh(new THREE.BoxGeometry(0.7, 0.45, 0.35), mats.tank);
  tank.name = 'fuelTank';
  tank.position.set(-0.2, 0.55, 0.88);
  tank.castShadow = true;
  upper.add(tank);
  const sensor = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 0.22, 12), mats.piston);
  sensor.position.set(-0.2, 0.82, 0.88);
  upper.add(sensor);

  // Status beacon
  const beacon = new THREE.Mesh(new THREE.SphereGeometry(0.09, 16, 16), mats.accent.clone());
  beacon.name = 'statusBeacon';
  beacon.position.set(0.45, 1.85, -0.05);
  upper.add(beacon);

  // Boom / arm / bucket
  const boomPivot = new THREE.Group();
  boomPivot.name = 'boomPivot';
  boomPivot.position.set(0.75, 0.85, 0.35);
  upper.add(boomPivot);

  const boom = new THREE.Mesh(new THREE.BoxGeometry(2.4, 0.28, 0.28), mats.body);
  boom.position.set(1.1, 0.55, 0);
  boom.rotation.z = 0.45;
  boom.castShadow = true;
  boomPivot.add(boom);

  const boomPiston = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 1.5, 10), mats.piston);
  boomPiston.position.set(0.65, 0.35, -0.08);
  boomPiston.rotation.z = 1.05;
  boomPivot.add(boomPiston);

  const armPivot = new THREE.Group();
  armPivot.name = 'armPivot';
  armPivot.position.set(2.1, 1.45, 0);
  boomPivot.add(armPivot);

  const arm = new THREE.Mesh(new THREE.BoxGeometry(1.7, 0.22, 0.24), mats.body);
  arm.position.set(0.75, -0.2, 0);
  arm.rotation.z = -0.85;
  arm.castShadow = true;
  armPivot.add(arm);

  const armPiston = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 1.2, 10), mats.piston);
  armPiston.position.set(0.45, 0.05, 0.08);
  armPiston.rotation.z = 0.5;
  armPivot.add(armPiston);

  const bucketPivot = new THREE.Group();
  bucketPivot.name = 'bucketPivot';
  bucketPivot.position.set(1.45, -0.95, 0);
  armPivot.add(bucketPivot);

  const bucketGroup = new THREE.Group();
  bucketGroup.name = 'bucket';
  const bucketShell = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.45, 0.72), mats.dark);
  bucketShell.position.set(0.25, -0.12, 0);
  bucketShell.castShadow = true;
  bucketGroup.add(bucketShell);
  const bucketLip = new THREE.Mesh(new THREE.BoxGeometry(0.78, 0.08, 0.76), mats.piston);
  bucketLip.position.set(0.42, -0.32, 0);
  bucketLip.rotation.z = -0.25;
  bucketGroup.add(bucketLip);
  const teethMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.7, roughness: 0.3 });
  for (let i = -2; i <= 2; i++) {
    const tooth = new THREE.Mesh(new THREE.ConeGeometry(0.045, 0.16, 6), teethMat);
    tooth.position.set(0.62, -0.38, i * 0.14);
    tooth.rotation.z = -Math.PI / 2;
    bucketGroup.add(tooth);
  }
  bucketPivot.add(bucketGroup);

  // Ground shadow receiver
  const shadow = new THREE.Mesh(new THREE.PlaneGeometry(8, 8), new THREE.ShadowMaterial({ opacity: 0.22 }));
  shadow.rotation.x = -Math.PI / 2;
  shadow.position.y = 0.01;
  shadow.receiveShadow = true;
  shadow.name = 'groundShadow';
  root.add(shadow);

  // Store refs for animation/highlight
  root.userData.refs = { upper, boomPivot, armPivot, bucketPivot, beacon, tank, bodyMats: [mats.body], accentMat: mats.accent, tankMat: mats.tank };
  return root;
}

export function initExcavator3D(options) {
  const container = document.getElementById(options.containerId);
  if (!container) return;
  const ui = {
    select: document.getElementById(options.selectId),
    status: document.getElementById(options.statusId),
    fuel: document.getElementById(options.fuelId),
    alert: document.getElementById(options.alertId),
    autoRotate: document.getElementById(options.autoRotateId),
    inspect: document.getElementById(options.inspectId),
    highlight: document.getElementById(options.highlightId),
    reset: document.getElementById(options.resetId),
    fallback: document.getElementById(options.fallbackId),
  };

  const hasWebGL = (() => {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) { return false; }
  })();

  if (!hasWebGL) {
    container.style.display = 'none';
    if (ui.fallback) ui.fallback.classList.remove('hidden');
    return;
  }

  const fleet = Array.isArray(options.fleet) ? options.fleet : [];
  let current = fleet[0] || null;

  const scene = new THREE.Scene();
  scene.fog = new THREE.Fog(0x0b1220, 10, 28);

  const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
  const defaultCamPos = new THREE.Vector3(6.5, 4.5, 7.5);
  const defaultTarget = new THREE.Vector3(0.4, 1.0, 0);
  camera.position.copy(defaultCamPos);

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.setClearColor(0x000000, 0);
  container.appendChild(renderer.domElement);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.target.copy(defaultTarget);
  controls.enableDamping = true;
  controls.dampingFactor = 0.06;
  controls.minDistance = 4;
  controls.maxDistance = 16;
  controls.maxPolarAngle = Math.PI * 0.49;
  controls.autoRotate = !!(ui.autoRotate && ui.autoRotate.checked);
  controls.autoRotateSpeed = 1.0;

  // Lights
  scene.add(new THREE.HemisphereLight(0xbfdcff, 0x0f172a, 0.85));
  const ambient = new THREE.AmbientLight(0xffffff, 0.25);
  scene.add(ambient);
  const dir = new THREE.DirectionalLight(0xfff1d6, 1.8);
  dir.position.set(6, 8, 5);
  dir.castShadow = true;
  dir.shadow.mapSize.set(1024, 1024);
  dir.shadow.camera.near = 0.5;
  dir.shadow.camera.far = 30;
  dir.shadow.camera.left = -6;
  dir.shadow.camera.right = 6;
  dir.shadow.camera.top = 6;
  dir.shadow.camera.bottom = -6;
  scene.add(dir);
  const rim = new THREE.DirectionalLight(0x7dd3fc, 0.9);
  rim.position.set(-6, 4, -5);
  scene.add(rim);
  const fill = new THREE.PointLight(0xf97316, 0.5, 20);
  fill.position.set(0, 3, 4);
  scene.add(fill);

  // Ground grid
  const grid = new THREE.GridHelper(14, 20, 0x334155, 0x1e293b);
  grid.position.y = 0.01;
  if (grid.material) { grid.material.opacity = 0.35; grid.material.transparent = true; }
  scene.add(grid);
  const floor = new THREE.Mesh(new THREE.CircleGeometry(5.5, 48), new THREE.MeshStandardMaterial({ color: 0x0b1220, metalness: 0.2, roughness: 0.95 }));
  floor.rotation.x = -Math.PI / 2;
  floor.position.y = 0;
  floor.receiveShadow = true;
  scene.add(floor);

  let modelRoot = null;
  let refs = {};
  let mixer = null;
  let inspectT = 0;
  let loadedUnit = null;
  const loader = new GLTFLoader();

  function applyStatus(unit) {
    const hasAlert = !!unit.has_alert;
    const color = statusColor(unit.status, hasAlert);
    const beacon = refs.beacon;
    if (beacon && beacon.material) {
      beacon.material.color.setHex(color);
      beacon.material.emissive.setHex(color);
      beacon.material.emissiveIntensity = hasAlert ? 1.6 : 0.7;
    }
    if (refs.bodyMats) {
      refs.bodyMats.forEach((m) => m.color.setHex(hasAlert ? 0xb45309 : 0xf59e0b));
    }
    if (refs.tankMat) {
      refs.tankMat.emissive.setHex(hasAlert ? 0xef4444 : 0x000000);
      refs.tankMat.emissiveIntensity = hasAlert ? 0.85 : 0;
    }
    if (ui.status) {
      ui.status.textContent = unit.status || '-';
      ui.status.className = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ' +
        (unit.status === 'ON' ? 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30' :
         unit.status === 'IDLE' ? 'bg-amber-500/15 text-amber-300 ring-amber-500/30' :
         'bg-rose-500/15 text-rose-300 ring-rose-500/30');
    }
    if (ui.fuel) ui.fuel.textContent = `${Number(unit.fuel_level).toLocaleString('id-ID')} L (${unit.fuel_percent}%)`;
    if (ui.alert) {
      ui.alert.textContent = hasAlert ? 'ALERT AKTIF' : 'Aman';
      ui.alert.className = 'text-xs font-bold ' + (hasAlert ? 'text-rose-400' : 'text-emerald-400');
    }
  }

  function clearModel() {
    if (modelRoot) {
      scene.remove(modelRoot);
      disposeObject(modelRoot);
      modelRoot = null;
    }
    mixer = null;
    refs = {};
  }

  function attachProcedural(unit) {
    clearModel();
    modelRoot = buildProceduralExcavator();
    refs = modelRoot.userData.refs || {};
    scene.add(modelRoot);
    applyStatus(unit);
  }

  function tryLoadExternal(unit) {
    const code = String(unit.unit_code || '').toLowerCase();
    const candidates = [
      `models/excavators/${code}.glb`,
      `models/excavators/${code}.gltf`,
      `models/excavator.glb`,
      `models/excavator.gltf`,
    ];
    let i = 0;
    const tryNext = () => {
      if (i >= candidates.length) { attachProcedural(unit); return; }
      const url = candidates[i++];
      loader.load(url, (gltf) => {
        clearModel();
        modelRoot = gltf.scene || gltf.scenes[0];
        modelRoot.name = 'ExternalExcavator';
        // Normalize size/position
        const box = new THREE.Box3().setFromObject(modelRoot);
        const size = new THREE.Vector3(); box.getSize(size);
        const maxDim = Math.max(size.x, size.y, size.z) || 1;
        const scale = 3.2 / maxDim;
        modelRoot.scale.setScalar(scale);
        box.setFromObject(modelRoot);
        const center = new THREE.Vector3(); box.getCenter(center);
        modelRoot.position.sub(center);
        box.setFromObject(modelRoot);
        modelRoot.position.y -= box.min.y;
        modelRoot.traverse((c) => { if (c.isMesh) { c.castShadow = true; c.receiveShadow = true; } });
        // Try to find refs by name heuristics; fallback to procedural refs for animation if missing
        refs = {};
        modelRoot.traverse((c) => {
          const n = (c.name || '').toLowerCase();
          if (n.includes('beacon') || n.includes('lamp')) refs.beacon = c;
          if (n.includes('tank')) { refs.tank = c; refs.tankMat = c.material; }
          if (n.includes('boom')) refs.boomPivot = c;
          if (n.includes('arm') && !n.includes('farm')) refs.armPivot = c;
          if (n.includes('bucket')) refs.bucketPivot = c;
          if (n.includes('upper') || n.includes('body')) refs.upper = c;
        });
        scene.add(modelRoot);
        if (gltf.animations && gltf.animations.length) {
          mixer = new THREE.AnimationMixer(modelRoot);
          gltf.animations.forEach((clip) => mixer.clipAction(clip).play());
        }
        applyStatus(unit);
      }, undefined, () => tryNext());
    };
    tryNext();
  }

  function setUnit(unit) {
    current = unit;
    loadedUnit = unit.unit_code;
    if (ui.select) ui.select.value = unit.unit_code;
    // prefer external, fallback procedural
    tryLoadExternal(unit);
  }

  function resize() {
    const w = container.clientWidth || 640;
    const h = container.clientHeight || 420;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
  }

  resize();
  window.addEventListener('resize', resize);
  if (window.ResizeObserver) new ResizeObserver(resize).observe(container);

  if (ui.select) {
    ui.select.addEventListener('change', () => {
      const u = fleet.find((x) => x.unit_code === ui.select.value);
      if (u) setUnit(u);
    });
  }
  if (ui.autoRotate) ui.autoRotate.addEventListener('change', () => { controls.autoRotate = ui.autoRotate.checked; });
  if (ui.inspect) ui.inspect.addEventListener('input', () => { inspectT = Number(ui.inspect.value) / 100; });
  if (ui.reset) ui.reset.addEventListener('click', () => {
    controls.target.copy(defaultTarget);
    camera.position.copy(defaultCamPos);
    controls.update();
  });

  const clock = new THREE.Clock();
  function animate() {
    requestAnimationFrame(animate);
    const dt = clock.getDelta();
    const t = clock.elapsedTime;
    controls.update();
    if (mixer) mixer.update(dt);

    // Procedural inspection animation
    if (refs.boomPivot) refs.boomPivot.rotation.z = -0.12 + inspectT * 0.55;
    if (refs.armPivot) refs.armPivot.rotation.z = 0.05 - inspectT * 0.75;
    if (refs.bucketPivot) refs.bucketPivot.rotation.z = -0.15 + inspectT * 0.9;

    // Idle upper sway / alert pulse
    if (refs.upper) refs.upper.rotation.y = Math.sin(t * 0.25) * 0.03;
    if (refs.beacon && refs.beacon.material) {
      const hasAlert = !!(current && current.has_alert);
      const pulse = hasAlert ? (0.9 + Math.sin(t * 6) * 0.7) : (0.55 + Math.sin(t * 2.2) * 0.15);
      refs.beacon.material.emissiveIntensity = Math.max(0.2, pulse);
      refs.beacon.scale.setScalar(hasAlert ? (1 + Math.sin(t * 6) * 0.08) : 1);
    }
    if (refs.tankMat) {
      const hasAlert = !!(current && current.has_alert);
      const highlight = ui.highlight && ui.highlight.checked;
      if (hasAlert || highlight) {
        refs.tankMat.emissive.setHex(hasAlert ? 0xef4444 : 0x38bdf8);
        refs.tankMat.emissiveIntensity = hasAlert ? (0.45 + Math.sin(t * 5) * 0.45) : 0.55;
      } else {
        refs.tankMat.emissive.setHex(0x000000);
        refs.tankMat.emissiveIntensity = 0;
      }
    }

    renderer.render(scene, camera);
  }
  animate();

  // Initial unit
  const initialCode = options.initialUnit;
  const initial = fleet.find((u) => u.unit_code === initialCode) || fleet[0];
  if (initial) setUnit(initial);

  // Expose small API for dashboard sync
  container._exca3d = {
    setUnitByCode(code) { const u = fleet.find((x) => x.unit_code === code); if (u) setUnit(u); },
    getCurrent() { return current; },
    refreshFleet(newFleet) {
      if (Array.isArray(newFleet)) {
        options.fleet = newFleet;
        const c = newFleet.find((x) => x.unit_code === (current && current.unit_code)) || newFleet[0];
        if (c) { current = c; applyStatus(c); if (ui.select) ui.select.value = c.unit_code; }
      }
    }
  };
}
