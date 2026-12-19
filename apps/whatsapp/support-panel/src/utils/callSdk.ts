type RuntimeConfig = {
  enabled?: boolean;
  mode?: 'sdk' | 'tel';
  fallback_tel?: boolean;
  sdk?: {
    enabled?: boolean;
    provider?: 'aircall_everywhere' | 'custom';
    workspace_size?: 'big' | 'small' | 'auto';
    script_url?: string;
    global_object?: string;
    open_method?: string;
    dial_method?: string;
  };
};

// package ships without TS types
// @ts-ignore
import AircallWorkspace from 'aircall-everywhere';

type WorkspaceInstance = {
  send: (event: string, payload?: Record<string, any>, callback?: (success: boolean, data?: any) => void) => void;
  on?: (event: string, callback: (payload: any) => void) => void;
  isLoggedIn?: (cb: (res: boolean) => void) => void;
};

const loadedScripts = new Map<string, Promise<void>>();
let aircallWorkspaceInstance: WorkspaceInstance | null = null;
let aircallLoggedIn = false;
const pendingAircallDials: Array<{
  phone: string;
  resolve: (value: any) => void;
  reject: (reason?: any) => void;
}> = [];
const AIRCALL_CONTAINER_ID = 'aircall-everywhere-workspace';

function loadScript(src: string): Promise<void> {
  if (!src) return Promise.resolve();
  if (loadedScripts.has(src)) {
    return loadedScripts.get(src)!;
  }

  const promise = new Promise<void>((resolve, reject) => {
    const existing = document.querySelector(`script[src="${src}"]`) as HTMLScriptElement | null;
    if (existing) {
      if (existing.dataset.loaded === '1') {
        resolve();
        return;
      }
      existing.addEventListener('load', () => resolve(), { once: true });
      existing.addEventListener('error', () => reject(new Error('Failed to load SDK script')), { once: true });
      return;
    }

    const script = document.createElement('script');
    script.src = src;
    script.async = true;
    script.onload = () => {
      script.dataset.loaded = '1';
      resolve();
    };
    script.onerror = () => reject(new Error('Failed to load SDK script'));
    document.head.appendChild(script);
  });

  loadedScripts.set(src, promise);
  return promise;
}

function resolvePath(root: any, path: string): any {
  if (!root || !path) return undefined;
  return path.split('.').reduce((acc: any, key: string) => (acc ? acc[key] : undefined), root);
}

function ensureAircallContainer(): string {
  let container = document.getElementById(AIRCALL_CONTAINER_ID);
  if (!container) {
    container = document.createElement('div');
    container.id = AIRCALL_CONTAINER_ID;
    container.style.position = 'fixed';
    container.style.bottom = '16px';
    container.style.right = '16px';
    container.style.width = '666px';
    container.style.height = '376px';
    container.style.maxWidth = 'calc(100vw - 24px)';
    container.style.maxHeight = 'calc(100vh - 24px)';
    container.style.zIndex = '9999';
    container.style.background = '#fff';
    container.style.borderRadius = '12px';
    container.style.boxShadow = '0 8px 30px rgba(15, 23, 42, 0.25)';
    container.style.overflow = 'hidden';
    document.body.appendChild(container);
  }

  return `#${AIRCALL_CONTAINER_ID}`;
}

function applyAircallSize(size: 'big' | 'small' | 'auto' = 'big') {
  const container = document.getElementById(AIRCALL_CONTAINER_ID);
  if (!container) return;

  if (size === 'small') {
    container.style.width = '600px';
    container.style.height = '376px';
    return;
  }

  if (size === 'auto') {
    container.style.width = 'calc(100vw - 24px)';
    container.style.height = 'calc(100vh - 24px)';
    return;
  }

  container.style.width = '666px';
  container.style.height = '376px';
}

function getAircallWorkspace(size: 'big' | 'small' | 'auto' = 'big'): WorkspaceInstance {
  ensureAircallContainer();
  applyAircallSize(size);

  if (aircallWorkspaceInstance) {
    return aircallWorkspaceInstance;
  }

  const selector = `#${AIRCALL_CONTAINER_ID}`;
  const instance = new AircallWorkspace({
    domToLoadWorkspace: selector,
    integrationToLoad: undefined,
    size,
    debug: true,
    onLogin: () => {
      aircallLoggedIn = true;
      flushPendingAircallDials();
    },
    onLogout: () => {
      aircallLoggedIn = false;
    },
  }) as WorkspaceInstance;

  aircallWorkspaceInstance = instance;
  return instance;
}

function sendDialNumber(workspace: WorkspaceInstance, phone: string): Promise<any> {
  return new Promise((resolve, reject) => {
    workspace.send('dial_number', { phone_number: phone }, (success: boolean, data?: any) => {
      if (success) {
        resolve(data ?? { ok: true });
        return;
      }
      reject(data ?? new Error('Aircall dial failed'));
    });
  });
}

function flushPendingAircallDials() {
  const workspace = aircallWorkspaceInstance;
  if (!workspace || !aircallLoggedIn || pendingAircallDials.length === 0) {
    return;
  }

  const queued = pendingAircallDials.splice(0, pendingAircallDials.length);
  queued.forEach(({ phone, resolve, reject }) => {
    sendDialNumber(workspace, phone).then(resolve).catch(reject);
  });
}

function queueDialUntilLogin(phone: string): Promise<any> {
  return new Promise((resolve, reject) => {
    pendingAircallDials.push({ phone, resolve, reject });

    setTimeout(() => {
      const index = pendingAircallDials.findIndex((item) => item.resolve === resolve);
      if (index >= 0) {
        pendingAircallDials.splice(index, 1);
        reject(
          new Error('Aircall Workspace is not logged in yet. Complete login in the embedded dialer and try again.')
        );
      }
    }, 30000);
  });
}

function dialUsingAircallEverywhere(phone: string, config: RuntimeConfig) {
  const size = config?.sdk?.workspace_size || 'big';
  const workspace = getAircallWorkspace(size);

  return new Promise<any>((resolve, reject) => {
    const startDial = () => {
      sendDialNumber(workspace, phone)
        .then(resolve)
        .catch((err) => {
          const code = err?.code || err?.error_code;
          const message = String(err?.message || err?.error || '');
          if (code === 'not_ready' || code === 'no_answer' || /not ready/i.test(message)) {
            queueDialUntilLogin(phone).then(resolve).catch(reject);
            return;
          }
          reject(new Error(message || 'Aircall dial failed'));
        });
    };

    if (typeof workspace.isLoggedIn === 'function') {
      workspace.isLoggedIn((isLoggedIn: boolean) => {
        aircallLoggedIn = Boolean(isLoggedIn);
        if (aircallLoggedIn) {
          startDial();
          return;
        }
        queueDialUntilLogin(phone).then(resolve).catch(reject);
      });
      return;
    }

    if (aircallLoggedIn) {
      startDial();
      return;
    }

    queueDialUntilLogin(phone).then(resolve).catch(reject);
  });
}

export async function startSdkCall(config: RuntimeConfig, phone: string, payload: Record<string, any> = {}) {
  const sdk = config?.sdk || {};
  if (!sdk.enabled) {
    throw new Error('SDK disabled');
  }

  if ((sdk.provider || 'aircall_everywhere') === 'aircall_everywhere') {
    return dialUsingAircallEverywhere(phone, config);
  }

  const scriptUrl = String(sdk.script_url || '').trim();
  if (!scriptUrl) {
    throw new Error('SDK script URL is missing');
  }

  await loadScript(scriptUrl);

  const globalName = String(sdk.global_object || 'AircallPhone').trim();
  const openMethodName = String(sdk.open_method || 'show').trim();
  const dialMethodName = String(sdk.dial_method || 'dial').trim();

  const globalObject = resolvePath(window as any, globalName);
  if (!globalObject) {
    throw new Error(`SDK global "${globalName}" not found`);
  }

  const openMethod = resolvePath(globalObject, openMethodName);
  if (typeof openMethod === 'function') {
    try {
      openMethod.call(globalObject);
    } catch {
      // ignore open errors; dial may still work
    }
  }

  const dialMethod = resolvePath(globalObject, dialMethodName);
  if (typeof dialMethod !== 'function') {
    throw new Error(`SDK dial method "${dialMethodName}" not found`);
  }

  return dialMethod.call(globalObject, phone, payload);
}
