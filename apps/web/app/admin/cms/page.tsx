"use client";

import { FormEvent, useCallback, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import {
  ArrowLeft,
  Building2,
  CalendarDays,
  CircleDollarSign,
  ExternalLink,
  FileText,
  Image as ImageIcon,
  LayoutDashboard,
  LogOut,
  MessageSquare,
  Plus,
  RefreshCw,
  Search,
  Send,
  Settings as SettingsIcon,
  SlidersHorizontal,
  Upload,
  Users,
  Warehouse,
  X,
} from "lucide-react";

type Organization = {
  id: string;
  name: string;
  type: string;
  permissions: string[];
};
type Version = {
  id?: number;
  version_id?: number;
  version: number;
  locale: string;
  title: string;
  slug: string;
  excerpt?: string;
};
type Content = {
  id?: string;
  public_id?: string;
  status: string;
  versions: Version[];
};
type Media = {
  id: string;
  url: string;
  original_name: string;
  mime_type: string;
  alt_text?: string;
  size_bytes: number;
};
type AuthPolicy = {
  password_login: boolean;
  password_signup: boolean;
  otp_login: boolean;
  otp_signup: boolean;
  otp_email: boolean;
  otp_phone: boolean;
};
type MobileAppPolicy = {
  maintenance_mode: boolean;
  minimum_version: { ios: string; android: string };
  latest_version: { ios: string; android: string };
  store_url: { ios: string; android: string };
  update_message: string;
  force_update_message: string;
};
type Settings = {
  backups: {
    enabled: boolean;
    driver: "local" | "s3";
    schedule: string;
    retention_days: number;
    local_path: string;
    s3: {
      bucket: string;
      region: string;
      endpoint: string;
      path_prefix: string;
      credential_reference: string;
    };
  };
  email: {
    enabled: boolean;
    provider: "smtp" | "ses" | "postmark" | "sendgrid";
    from_address: string;
    from_name: string;
    credential_reference: string;
  };
  notification_channels: Record<string, boolean>;
  notification_providers: Record<
    string,
    { provider: string; credential_reference: string }
  >;
  features: Record<string, boolean>;
  authentication: { web: AuthPolicy; mobile: AuthPolicy };
  mobile_app: MobileAppPolicy;
  payment_methods: Array<{
    key: string;
    label: string;
    enabled: boolean;
    proof_required?: boolean;
    instructions?: string | null;
  }>;
  integrations: {
    whatsapp_panel_url: string;
    whatsapp_business_phone: string;
    public_app_url: string;
  };
};
type Tab = "pages" | "posts" | "media" | "settings";

const defaultAuth: AuthPolicy = {
  password_login: false,
  password_signup: false,
  otp_login: true,
  otp_signup: true,
  otp_email: true,
  otp_phone: true,
};
const defaultMobile: MobileAppPolicy = {
  maintenance_mode: false,
  minimum_version: { ios: "1.0.0", android: "1.0.0" },
  latest_version: { ios: "1.0.0", android: "1.0.0" },
  store_url: { ios: "", android: "" },
  update_message: "A newer LOGISTI app is available.",
  force_update_message: "Please update LOGISTI to continue.",
};
const defaults: Settings = {
  backups: {
    enabled: false,
    driver: "local",
    schedule: "0 2 * * *",
    retention_days: 30,
    local_path: "storage/app/backups",
    s3: {
      bucket: "",
      region: "me-central-1",
      endpoint: "",
      path_prefix: "backups",
      credential_reference: "",
    },
  },
  email: {
    enabled: true,
    provider: "smtp",
    from_address: "no-reply@logisti.ae",
    from_name: "LOGISTI",
    credential_reference: "env:MAIL_*",
  },
  notification_channels: {
    email: true,
    sms: false,
    whatsapp: false,
    push: false,
    in_app: true,
  },
  notification_providers: {
    sms: { provider: "twilio", credential_reference: "env:TWILIO_*" },
  },
  features: {
    demo_mode: true,
    cms: true,
    bookings: false,
    payments: false,
    supplier_portal: false,
    mobile_push: false,
    social_publishing: false,
  },
  authentication: { web: { ...defaultAuth }, mobile: { ...defaultAuth } },
  mobile_app: defaultMobile,
  payment_methods: [
    {
      key: "demo_gateway",
      label: "Demo payment",
      enabled: true,
      proof_required: false,
      instructions: "",
    },
    {
      key: "manual",
      label: "Bank transfer / cash",
      enabled: true,
      proof_required: true,
      instructions: "Upload a receipt or enter a payment reference.",
    },
  ],
  integrations: {
    whatsapp_panel_url: "",
    whatsapp_business_phone: "",
    public_app_url: "",
  },
};
const storageKey = "logisti-cms-session";
const latest = (item: Content) =>
  [...item.versions].sort((a, b) => b.version - a.version)[0];

export default function CmsAdminPage() {
  const [token, setToken] = useState("");
  const [organization, setOrganization] = useState<Organization | null>(null);
  const [tab, setTab] = useState<Tab>("pages");
  const [content, setContent] = useState<Content[]>([]);
  const [media, setMedia] = useState<Media[]>([]);
  const [settings, setSettings] = useState<Settings>(defaults);
  const [query, setQuery] = useState("");
  const [creating, setCreating] = useState(false);
  const [notice, setNotice] = useState("");
  const [busy, setBusy] = useState(false);
  const api = useCallback(
    async (
      path: string,
      init: RequestInit = {},
      auth = token,
      org = organization?.id,
    ) => {
      const headers = new Headers(init.headers);
      headers.set("Accept", "application/json");
      if (auth) headers.set("Authorization", `Bearer ${auth}`);
      if (org) headers.set("X-Organization-ID", org);
      if (init.body && !(init.body instanceof FormData))
        headers.set("Content-Type", "application/json");
      const response = await fetch(`/backend/api/v1${path}`, {
        ...init,
        headers,
      });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok)
        throw new Error(
          payload.message ??
            Object.values(payload.errors ?? {})
              .flat()
              .join(" ") ??
            "Request failed.",
        );
      return payload;
    },
    [organization?.id, token],
  );
  const load = useCallback(async () => {
    if (!token || !organization) return;
    setBusy(true);
    try {
      if (tab === "settings") {
        const r = await api("/admin/settings");
        setSettings({
          backups: r.data.backups.configuration,
          email: r.data.email.configuration,
          notification_channels: r.data.notifications.channels,
          notification_providers: r.data.notifications.providers,
          features: r.data.features.flags,
          authentication:
            r.data.authentication?.clients ?? defaults.authentication,
          mobile_app: r.data.mobile?.application ?? defaultMobile,
          payment_methods:
            r.data.payments?.methods?.methods ?? defaults.payment_methods,
          integrations: r.data.integrations?.channels ?? defaults.integrations,
        });
      } else if (tab === "media") {
        const r = await api("/admin/cms/media");
        setMedia(r.data ?? []);
      } else {
        const r = await api(`/admin/cms/${tab}`);
        setContent(r.data ?? []);
      }
    } catch (e) {
      setNotice(e instanceof Error ? e.message : "Unable to load records.");
    } finally {
      setBusy(false);
    }
  }, [api, organization, tab, token]);
  useEffect(() => {
    const requested = new URLSearchParams(location.search).get("tab");
    if (["pages", "posts", "media", "settings"].includes(requested ?? ""))
      setTab(requested as Tab);
    const saved = sessionStorage.getItem(storageKey);
    if (saved) {
      const session = JSON.parse(saved);
      setToken(session.token);
      setOrganization(session.organization);
    }
  }, []);
  useEffect(() => {
    setCreating(false);
    setQuery("");
    void load();
  }, [load]);
  const listedContent = useMemo(
    () =>
      content.filter((i) =>
        `${latest(i)?.title} ${latest(i)?.slug} ${i.status}`
          .toLowerCase()
          .includes(query.toLowerCase()),
      ),
    [content, query],
  );
  const listedMedia = useMemo(
    () =>
      media.filter((i) =>
        `${i.original_name} ${i.mime_type} ${i.alt_text}`
          .toLowerCase()
          .includes(query.toLowerCase()),
      ),
    [media, query],
  );

  async function login(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setNotice("");
    const f = new FormData(e.currentTarget);
    try {
      const r = await api(
        "/auth/login",
        {
          method: "POST",
          body: JSON.stringify({
            email: f.get("email"),
            password: f.get("password"),
            device_name: "Admin web console",
          }),
        },
        "",
        undefined,
      );
      const nextToken = r.data.access_token;
      const orgs = await api("/organizations", {}, nextToken, undefined);
      const platform = (orgs.data as Organization[]).find(
        (i) =>
          i.type === "platform" && i.permissions.includes("cms.content.read"),
      );
      if (!platform)
        throw new Error(
          "This account does not have platform administration access.",
        );
      setToken(nextToken);
      setOrganization(platform);
      sessionStorage.setItem(
        storageKey,
        JSON.stringify({ token: nextToken, organization: platform }),
      );
    } catch (error) {
      setNotice(error instanceof Error ? error.message : "Login failed.");
    } finally {
      setBusy(false);
    }
  }
  async function createContent(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    const f = new FormData(e.currentTarget);
    const title = String(f.get("title"));
    const payload = {
      locale: f.get("locale"),
      title,
      slug: f.get("slug"),
      excerpt: f.get("excerpt"),
      blocks: [
        {
          type: "hero",
          data: {
            eyebrow: tab === "posts" ? "LOGISTI INSIGHTS" : "LOGISTI",
            heading: title,
            body: f.get("excerpt"),
          },
        },
        { type: "rich_text", data: { content: f.get("body") } },
      ],
      seo: {
        title: f.get("seo_title") || title,
        description: f.get("seo_description"),
        robots: "index,follow",
      },
    };
    try {
      await api(`/admin/cms/${tab}`, {
        method: "POST",
        body: JSON.stringify(payload),
      });
      setCreating(false);
      setNotice("Draft created.");
      await load();
    } catch (error) {
      setNotice(
        error instanceof Error ? error.message : "Unable to create content.",
      );
    } finally {
      setBusy(false);
    }
  }
  async function upload(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    try {
      await api("/admin/cms/media", {
        method: "POST",
        body: new FormData(e.currentTarget),
      });
      setCreating(false);
      setNotice("Media uploaded.");
      await load();
    } catch (error) {
      setNotice(error instanceof Error ? error.message : "Upload failed.");
    } finally {
      setBusy(false);
    }
  }
  async function preview(item: Content) {
    const v = latest(item);
    const id = v?.version_id ?? v?.id;
    if (!id) return;
    try {
      const r = await api(`/admin/cms/versions/${id}/preview-link`, {
        method: "POST",
      });
      window.open(r.data.url, "_blank", "noopener,noreferrer");
    } catch (error) {
      setNotice(error instanceof Error ? error.message : "Preview failed.");
    }
  }
  async function publish(item: Content) {
    const v = latest(item);
    const page = item.id ?? item.public_id;
    const id = v?.version_id ?? v?.id;
    if (!page || !id) return;
    setBusy(true);
    try {
      await api(`/admin/cms/pages/${page}/versions/${id}/publish`, {
        method: "POST",
      });
      setNotice(`Published ${v.title}.`);
      await load();
    } catch (error) {
      setNotice(error instanceof Error ? error.message : "Publish failed.");
    } finally {
      setBusy(false);
    }
  }
  async function saveSettings(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setNotice("");
    try {
      const payload = {
        ...settings,
        payment_methods: { methods: settings.payment_methods },
      };
      const r = await api("/admin/settings", {
        method: "PUT",
        body: JSON.stringify(payload),
      });
      if (r?.data) {
        setSettings({
          backups: r.data.backups.configuration,
          email: r.data.email.configuration,
          notification_channels: r.data.notifications.channels,
          notification_providers: r.data.notifications.providers,
          features: r.data.features.flags,
          authentication:
            r.data.authentication?.clients ?? defaults.authentication,
          mobile_app: r.data.mobile?.application ?? defaultMobile,
          payment_methods:
            r.data.payments?.methods?.methods ?? settings.payment_methods,
          integrations: r.data.integrations?.channels ?? settings.integrations,
        });
      }
      setNotice("Site settings saved.");
    } catch (error) {
      setNotice(
        error instanceof Error ? error.message : "Unable to save settings.",
      );
    } finally {
      setBusy(false);
    }
  }
  function switchTab(next: Tab) {
    setTab(next);
    setCreating(false);
    history.replaceState(null, "", `/admin/cms?tab=${next}`);
  }
  function logout() {
    sessionStorage.removeItem(storageKey);
    setToken("");
    setOrganization(null);
  }

  if (!token || !organization)
    return (
      <main className="cms-admin-login">
        <Link href="/?view=admin" className="logo-button">
          <img src="/assets/logo.png" alt="LOGISTI" />
        </Link>
        <form onSubmit={login}>
          <span className="kicker">ADMIN WORKSPACE</span>
          <h1>Manage LOGISTI.</h1>
          <p>Sign in with a platform administrator account.</p>
          <label>
            Email
            <input name="email" type="email" required />
          </label>
          <label>
            Password
            <input name="password" type="password" required />
          </label>
          {notice && <div className="cms-notice">{notice}</div>}
          <button className="button primary" disabled={busy}>
            {busy ? "Signing in…" : "Sign in"}
          </button>
        </form>
      </main>
    );
  const title =
    tab === "media"
      ? "Media library"
      : tab === "settings"
        ? "Site settings"
        : tab === "posts"
          ? "Website posts"
          : tab[0].toUpperCase() + tab.slice(1);
  return (
    <main className="cms-admin">
      <aside>
        <Link href="/?view=admin" className="logo-button">
          <img src="/assets/logo.png" alt="LOGISTI" />
        </Link>
        <span className="workspace-label">ADMIN WORKSPACE</span>
        <Link className="cms-side-link" href="/?view=admin">
          <LayoutDashboard size={18} />
          Overview
        </Link>
        <Link className="cms-side-link" href="/admin/warehouses">
          <Warehouse size={18} />
          Warehouses
        </Link>
        <Link className="cms-side-link" href="/admin/suppliers">
          <Building2 size={18} />
          Suppliers
        </Link>
        <Link className="cms-side-link" href="/admin/customers">
          <Users size={18} />
          Customers
        </Link>
        <Link className="cms-side-link" href="/admin/requirements">
          <MessageSquare size={18} />
          Enquiries
        </Link>
        <Link className="cms-side-link" href="/admin/quotations">
          <FileText size={18} />
          Quotations
        </Link>
        <Link className="cms-side-link" href="/admin/bookings">
          <CalendarDays size={18} />
          Bookings
        </Link>
        <Link className="cms-side-link" href="/admin/payments">
          <CircleDollarSign size={18} />
          Payments
        </Link>
        <Link className="cms-side-link" href="/admin/master-data">
          <SlidersHorizontal size={18} />
          Master data
        </Link>
        <span className="workspace-label cms-section-label">
          CONTENT & PLATFORM
        </span>
        {(["pages", "posts", "media", "settings"] as const).map((name) => (
          <button
            key={name}
            className={tab === name ? "selected" : ""}
            onClick={() => switchTab(name)}
          >
            {name === "media" ? (
              <ImageIcon size={18} />
            ) : name === "settings" ? (
              <SettingsIcon size={18} />
            ) : (
              <FileText size={18} />
            )}
            <span>
              {name === "posts"
                ? "Website posts"
                : name[0].toUpperCase() + name.slice(1)}
            </span>
          </button>
        ))}
        <button className="cms-logout" onClick={logout}>
          <LogOut size={18} />
          Log out
        </button>
      </aside>
      <section>
        <header>
          <div>
            <small>{organization.name}</small>
            <b>{title}</b>
          </div>
          <Link href="/?view=admin">
            <ArrowLeft size={17} />
            Operations
          </Link>
        </header>
        <div className="cms-admin-body">
          <div className="cms-list-header">
            <div>
              <span className="kicker">{tab.toUpperCase()}</span>
              <h1>{title}</h1>
              <p>
                {tab === "settings"
                  ? "Configure platform-wide policies and integrations."
                  : tab === "posts"
                    ? "Manage editorial content published on the LOGISTI website."
                    : "Search, review and manage records from one place."}
              </p>
            </div>
            {tab !== "settings" && (
              <button
                className="button primary"
                onClick={() => setCreating(true)}
              >
                <Plus size={17} />
                {tab === "media"
                  ? "Upload media"
                  : tab === "posts"
                    ? "Create website post"
                    : "Create page"}
              </button>
            )}
          </div>
          {notice && <div className="cms-notice">{notice}</div>}
          {tab === "settings" ? (
            <SettingsPanel
              value={settings}
              change={setSettings}
              save={saveSettings}
              busy={busy}
            />
          ) : (
            <>
              <div className="cms-list-toolbar">
                <label>
                  <Search size={17} />
                  <input
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder={`Search ${tab}…`}
                  />
                </label>
                <button
                  className="button secondary"
                  onClick={() => void load()}
                >
                  <RefreshCw size={16} />
                  Refresh
                </button>
              </div>
              {tab === "media" ? (
                <MediaGrid items={listedMedia} />
              ) : (
                <ContentTable
                  items={listedContent}
                  busy={busy}
                  preview={preview}
                  publish={publish}
                />
              )}
            </>
          )}
          {creating && (
            <CreateDrawer
              tab={tab}
              busy={busy}
              close={() => setCreating(false)}
              create={createContent}
              upload={upload}
            />
          )}
        </div>
      </section>
    </main>
  );
}

function ContentTable({
  items,
  busy,
  preview,
  publish,
}: {
  items: Content[];
  busy: boolean;
  preview: (i: Content) => void;
  publish: (i: Content) => void;
}) {
  return (
    <div className="cms-table-card">
      <table>
        <thead>
          <tr>
            <th>Title</th>
            <th>Language</th>
            <th>URL</th>
            <th>Revision</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          {items.map((i) => {
            const v = latest(i);
            return (
              <tr key={i.id ?? i.public_id}>
                <td>
                  <b>{v?.title ?? "Untitled"}</b>
                  <small>{v?.excerpt}</small>
                </td>
                <td>{v?.locale?.toUpperCase()}</td>
                <td>
                  /{v?.locale}/{v?.slug}
                </td>
                <td>v{v?.version}</td>
                <td>
                  <span
                    className={`badge ${i.status === "published" ? "green" : "amber"}`}
                  >
                    {i.status}
                  </span>
                </td>
                <td>
                  <div className="row-actions">
                    <button title="Preview" onClick={() => void preview(i)}>
                      <ExternalLink size={16} />
                    </button>
                    <button
                      title="Publish"
                      onClick={() => void publish(i)}
                      disabled={busy}
                    >
                      <Send size={16} />
                    </button>
                  </div>
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
      {!items.length && (
        <Empty icon={<FileText />} text="No matching records" />
      )}
    </div>
  );
}
function MediaGrid({ items }: { items: Media[] }) {
  return (
    <div className="cms-media-grid">
      {items.map((a) => (
        <article key={a.id}>
          {a.mime_type.startsWith("image/") ? (
            <img src={a.url} alt={a.alt_text ?? ""} />
          ) : (
            <div className="cms-file">
              <FileText />
            </div>
          )}
          <div>
            <b>{a.original_name}</b>
            <small>
              {a.mime_type} · {Math.ceil(a.size_bytes / 1024)} KB
            </small>
            <p>{a.alt_text}</p>
          </div>
        </article>
      ))}
      {!items.length && <Empty icon={<ImageIcon />} text="No matching media" />}
    </div>
  );
}
function Empty({ icon, text }: { icon: React.ReactNode; text: string }) {
  return (
    <div className="cms-empty">
      {icon}
      <b>{text}</b>
      <p>Change the search or create the first record.</p>
    </div>
  );
}

function CreateDrawer({
  tab,
  busy,
  close,
  create,
  upload,
}: {
  tab: Tab;
  busy: boolean;
  close: () => void;
  create: (e: FormEvent<HTMLFormElement>) => void;
  upload: (e: FormEvent<HTMLFormElement>) => void;
}) {
  return (
    <div
      className="cms-drawer-backdrop"
      onMouseDown={(e) => {
        if (e.target === e.currentTarget) close();
      }}
    >
      <aside className="cms-drawer">
        <header>
          <div>
            <span className="kicker">NEW RECORD</span>
            <h2>
              {tab === "media"
                ? "Upload media"
                : tab === "posts"
                  ? "Create website post"
                  : "Create page"}
            </h2>
          </div>
          <button onClick={close} aria-label="Close">
            <X />
          </button>
        </header>
        {tab === "media" ? (
          <form className="cms-drawer-form" onSubmit={upload}>
            <label>
              File
              <input name="file" type="file" required />
            </label>
            <label>
              Alternative text
              <input name="alt_text" />
            </label>
            <label>
              Copyright holder
              <input name="copyright_holder" />
            </label>
            <label>
              Source URL
              <input name="source_url" type="url" />
            </label>
            <button className="button primary" disabled={busy}>
              <Upload size={17} />
              Upload
            </button>
          </form>
        ) : (
          <form className="cms-drawer-form" onSubmit={create}>
            <label>
              Language
              <select name="locale">
                <option value="en">English</option>
                <option value="ar">Arabic</option>
              </select>
            </label>
            <label>
              Slug
              <input name="slug" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" />
            </label>
            <label>
              Title
              <input name="title" required />
            </label>
            <label>
              Excerpt
              <textarea name="excerpt" rows={2} required />
            </label>
            <label>
              Body
              <textarea name="body" rows={6} required />
            </label>
            <label>
              SEO title
              <input name="seo_title" />
            </label>
            <label>
              SEO description
              <input name="seo_description" required />
            </label>
            <button className="button primary" disabled={busy}>
              <Plus size={17} />
              Create draft
            </button>
          </form>
        )}
      </aside>
    </div>
  );
}

function SettingsPanel({
  value,
  change,
  save,
  busy,
}: {
  value: Settings;
  change: (v: Settings) => void;
  save: (e: FormEvent<HTMLFormElement>) => void;
  busy: boolean;
}) {
  const set = <K extends keyof Settings>(key: K, v: Settings[K]) =>
    change({ ...value, [key]: v });
  const auth = (
    client: "web" | "mobile",
    key: keyof AuthPolicy,
    checked: boolean,
  ) =>
    set("authentication", {
      ...value.authentication,
      [client]: { ...value.authentication[client], [key]: checked },
    });
  return (
    <form className="settings-form" onSubmit={save}>
      <fieldset>
        <legend>Customer authentication</legend>
        <p>
          Configure web and mobile independently. Admin and supplier password
          access remains available.
        </p>
        {(["web", "mobile"] as const).map((client) => (
          <div key={client} className="settings-grid auth-policy">
            <h3 className="wide">
              {client === "web" ? "Website" : "Mobile apps"}
            </h3>
            {Object.entries(value.authentication[client]).map(
              ([key, checked]) => (
                <Toggle
                  key={key}
                  label={key.replaceAll("_", " ")}
                  checked={checked}
                  onChange={(next) =>
                    auth(client, key as keyof AuthPolicy, next)
                  }
                />
              ),
            )}
          </div>
        ))}
      </fieldset>
      <fieldset>
        <legend>Backup storage</legend>
        <div className="settings-grid">
          <Toggle
            label="Enable scheduled backups"
            checked={value.backups.enabled}
            onChange={(enabled) =>
              set("backups", { ...value.backups, enabled })
            }
          />
          <label>
            Driver
            <select
              value={value.backups.driver}
              onChange={(e) =>
                set("backups", {
                  ...value.backups,
                  driver: e.target.value as "local" | "s3",
                })
              }
            >
              <option value="local">Local</option>
              <option value="s3">S3 compatible</option>
            </select>
          </label>
          <label>
            Schedule
            <input
              value={value.backups.schedule}
              onChange={(e) =>
                set("backups", { ...value.backups, schedule: e.target.value })
              }
            />
          </label>
          <label>
            Retention days
            <input
              type="number"
              value={value.backups.retention_days}
              onChange={(e) =>
                set("backups", {
                  ...value.backups,
                  retention_days: Number(e.target.value),
                })
              }
            />
          </label>
          <label className="wide">
            {value.backups.driver === "local" ? "Local path" : "S3 bucket"}
            <input
              value={
                value.backups.driver === "local"
                  ? value.backups.local_path
                  : (value.backups.s3.bucket ?? "")
              }
              onChange={(e) =>
                value.backups.driver === "local"
                  ? set("backups", {
                      ...value.backups,
                      local_path: e.target.value,
                    })
                  : set("backups", {
                      ...value.backups,
                      s3: { ...value.backups.s3, bucket: e.target.value },
                    })
              }
            />
          </label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Email</legend>
        <div className="settings-grid">
          <Toggle
            label="Enable email"
            checked={value.email.enabled}
            onChange={(enabled) => set("email", { ...value.email, enabled })}
          />
          <label>
            Provider
            <select
              value={value.email.provider}
              onChange={(e) =>
                set("email", {
                  ...value.email,
                  provider: e.target.value as Settings["email"]["provider"],
                })
              }
            >
              <option>smtp</option>
              <option>ses</option>
              <option>postmark</option>
              <option>sendgrid</option>
            </select>
          </label>
          <label>
            From address
            <input
              type="email"
              value={value.email.from_address}
              onChange={(e) =>
                set("email", { ...value.email, from_address: e.target.value })
              }
            />
          </label>
          <label>
            From name
            <input
              value={value.email.from_name}
              onChange={(e) =>
                set("email", { ...value.email, from_name: e.target.value })
              }
            />
          </label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Notification channels</legend>
        <div className="toggle-grid">
          {Object.entries(value.notification_channels).map(([k, v]) => (
            <Toggle
              key={k}
              label={k.replace("_", " ")}
              checked={v}
              onChange={(checked) =>
                set("notification_channels", {
                  ...value.notification_channels,
                  [k]: checked,
                })
              }
            />
          ))}
        </div>
      </fieldset>
      <fieldset>
        <legend>Payment methods</legend>
        <p>
          Enable the methods customers can use and require proof for bank
          transfers, cash, or other offline methods.
        </p>
        <div className="settings-grid">
          {value.payment_methods.map((method, index) => (
            <div className="settings-payment-method" key={method.key}>
              <label>
                Key
                <input
                  value={method.key}
                  onChange={(e) => {
                    const methods = [...value.payment_methods];
                    methods[index] = { ...method, key: e.target.value };
                    set("payment_methods", methods);
                  }}
                />
              </label>
              <label>
                Label
                <input
                  value={method.label}
                  onChange={(e) => {
                    const methods = [...value.payment_methods];
                    methods[index] = { ...method, label: e.target.value };
                    set("payment_methods", methods);
                  }}
                />
              </label>
              <Toggle
                label="Enabled"
                checked={method.enabled}
                onChange={(enabled) => {
                  const methods = [...value.payment_methods];
                  methods[index] = { ...method, enabled };
                  set("payment_methods", methods);
                }}
              />
              <Toggle
                label="Require proof"
                checked={Boolean(method.proof_required)}
                onChange={(proof_required) => {
                  const methods = [...value.payment_methods];
                  methods[index] = { ...method, proof_required };
                  set("payment_methods", methods);
                }}
              />
              <label className="wide">
                Customer instructions
                <textarea
                  value={method.instructions || ""}
                  onChange={(e) => {
                    const methods = [...value.payment_methods];
                    methods[index] = {
                      ...method,
                      instructions: e.target.value,
                    };
                    set("payment_methods", methods);
                  }}
                />
              </label>
            </div>
          ))}
        </div>
      </fieldset>
      <fieldset>
        <legend>Feature flags</legend>
        <div className="toggle-grid">
          {Object.entries(value.features).map(([k, v]) => (
            <Toggle
              key={k}
              label={k.replaceAll("_", " ")}
              checked={v}
              onChange={(checked) =>
                set("features", { ...value.features, [k]: checked })
              }
            />
          ))}
        </div>
      </fieldset>
      <button className="button primary" disabled={busy}>
        {busy ? "Saving…" : "Save settings"}
      </button>
    </form>
  );
}
function Toggle({
  label,
  checked,
  onChange,
}: {
  label: string;
  checked: boolean;
  onChange: (v: boolean) => void;
}) {
  return (
    <label className="settings-toggle">
      <input
        type="checkbox"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
      />
      <span>{label}</span>
    </label>
  );
}
