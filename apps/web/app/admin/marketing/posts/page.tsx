"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { MarketingSocialDraft } from "../../components/MarketingSocialDraft";
import { CalendarClock, Check, Eye, Plus, RefreshCw, X } from "lucide-react";
type Post = {
  public_id: string;
  title: string;
  channel: string;
  status: string;
  body: string;
  subject?: string | null;
  media?: { asset_id?: string | null; social_post_id?: string | null; brief?: string | null } | null;
  scheduled_at?: string;
  campaign?: { name: string };
  template?: { name: string };
  created_at?: string;
};
type SocialPost = { public_id: string; title: string; status: string; scheduled_at?: string | null; created_at?: string; variants: { account?: { name: string; provider: string } }[]; regional_content?: { language: string; campaign?: { name: string }; market?: { name: string } | null } | null };
type Session = { token: string; organization: { id: string; name: string } };
export default function MarketingPostsPage() {
  const [s, setS] = useState<Session | null>(null);
  const [items, setItems] = useState<Post[]>([]);
  const [socialItems, setSocialItems] = useState<SocialPost[]>([]);
  const [socialNotice, setSocialNotice] = useState('');
  const [notice, setNotice] = useState("");
  const [busy, setBusy] = useState(false);
  const [viewing, setViewing] = useState<Post | null>(null);
  const api = async (c: Session, path: string, init: RequestInit = {}) => {
    const r = await fetch(`/backend/api/v1${path}`, {
      ...init,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Authorization: `Bearer ${c.token}`,
        "X-Organization-ID": c.organization.id,
      },
    });
    const p = await r.json();
    if (!r.ok)
      throw new Error(
        Object.values(p.errors || {})
          .flat()
          .join(" ") ||
          p.message ||
          "Request failed.",
      );
    return p;
  };
  const load = async (c: Session) => {
    const [marketing, social] = await Promise.allSettled([api(c, "/admin/marketing/posts"), api(c, "/admin/social/posts")]);
    if (marketing.status === "fulfilled") { setItems(marketing.value.data || []); }
    else { setNotice(marketing.reason instanceof Error ? marketing.reason.message : "Unable to load marketing posts."); }
    if (social.status === "fulfilled") { setSocialItems(social.value.data || []); setSocialNotice(""); }
    else { setSocialItems([]); setSocialNotice("Social posts could not be loaded. Check your social publishing access and try Refresh."); }
  };
  useEffect(() => {
    const raw = sessionStorage.getItem("logisti-cms-session");
    if (!raw) return;
    const c = JSON.parse(raw) as Session;
    setS(c);
    void load(c);
  }, []);
  async function transition(post: Post, action: "approve" | "schedule") {
    if (!s) return;
    setBusy(true);
    try {
      if (action === "approve") {
        await api(s, `/admin/marketing/posts/${post.public_id}/approve`, {
          method: "POST",
          body: "{}",
        });
        setNotice(`${post.title} approved. Add a schedule before delivery.`);
      } else {
        const value = prompt(
          "Schedule for (ISO date/time)",
          new Date(Date.now() + 3600000).toISOString().slice(0, 16),
        );
        if (!value) return;
        await api(s, `/admin/marketing/posts/${post.public_id}/schedule`, {
          method: "POST",
          body: JSON.stringify({ scheduled_at: value }),
        });
        setNotice(`${post.title} scheduled.`);
      }
      await load(s);
    } catch (e) {
      setNotice(e instanceof Error ? e.message : "Unable to update post.");
    } finally {
      setBusy(false);
    }
  }
  if (!s)
    return (
      <main className="cms-admin-login">
        <Link className="button primary" href="/admin/cms">
          Sign in to administration
        </Link>
      </main>
    );
  return (
    <main className="cms-admin">
      <section>
        <header>
          <div>
            <small>{s.organization.name}</small>
            <b>Marketing posts</b>
          </div>
          <Link href="/admin">Administration</Link>
        </header>
        <div className="cms-admin-body">
          <div className="cms-list-header">
            <div>
              <span className="kicker">CAMPAIGN CONTENT</span>
              <h1>Marketing posts</h1>
              <p>
                Prepare campaign content, approve it, then deliver it through
                connected social accounts.
              </p>
            </div>
            <div className="button-row">
              <Link className="button secondary" href="/admin/social/accounts">
                Social accounts
              </Link>
              <Link className="button secondary" href="/admin/social/posts/create">Create social post</Link>
              <Link
                className="button primary"
                href="/admin/marketing/posts/create"
              >
                <Plus size={16} />
                Create post
              </Link>
            </div>
          </div>
          {notice && <div className="cms-notice">{notice}</div>}
          {socialNotice && <div className="cms-notice" role="status">{socialNotice}</div>}
          <div className="cms-table-card">
            <div className="campaign-list-toolbar">
              <span className="table-toolbar-title">Content queue</span>
              <button
                className="button secondary"
                onClick={() => s && void load(s)}
                disabled={busy}
              >
                <RefreshCw size={16} />
                Refresh
              </button>
            </div>
            <table>
              <thead>
                <tr>
                  <th>Post</th>
                  <th>Campaign</th>
                  <th>Channel</th>
                  <th>Status</th>
                  <th>Schedule</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {items.map((i) => (
                  <tr key={i.public_id}>
                    <td>
                      <b>{i.title}</b>
                      <small>{i.template?.name || "No template"}</small>
                    </td>
                    <td>{i.campaign?.name || "Unassigned"}</td>
                    <td>{i.channel}</td>
                    <td>
                      <span
                        className={`badge ${i.status === "sent" ? "green" : i.status === "approved" || i.status === "queued" ? "blue" : "amber"}`}
                      >
                        {i.status}
                      </span>
                    </td>
                    <td>
                      {i.scheduled_at
                        ? new Date(i.scheduled_at).toLocaleString("en-AE")
                        : "Not scheduled"}
                    </td>
                    <td>
                      <div className="row-actions">
                        <button type="button" title="View post" aria-label={`View ${i.title}`} onClick={() => setViewing(i)}><Eye size={16} /></button>
                        {i.channel === "social" && <MarketingSocialDraft session={s} postId={i.public_id}/>}
                        {i.status === "draft" && (
                          <button
                            title="Approve"
                            onClick={() => void transition(i, "approve")}
                            disabled={busy}
                          >
                            <Check size={16} />
                          </button>
                        )}
                        {i.status === "approved" && (
                          <button
                            title="Schedule"
                            onClick={() => void transition(i, "schedule")}
                            disabled={busy}
                          >
                            <CalendarClock size={16} />
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
                {socialItems.map((i) => {
                  const linkedMarketing = items.find((post) => post.media?.social_post_id === i.public_id);
                  const regional = i.regional_content;
                  const accountNames = [...new Set(i.variants.map((variant) => variant.account?.name).filter(Boolean))].join(", ");
                  const providers = [...new Set(i.variants.map((variant) => variant.account?.provider).filter(Boolean))].join(" / ");
                  const language = regional?.language === "en" ? "English" : regional?.language === "ar" ? "Arabic" : regional?.language === "bilingual" ? "Bilingual" : "";
                  return <tr key={`social-${i.public_id}`}>
                    <td><b>{i.title}</b><small>Social post{language ? ` · ${language}` : ""}{regional?.market?.name ? ` · ${regional.market.name}` : ""}</small></td>
                    <td>{regional?.campaign?.name || linkedMarketing?.campaign?.name || "Unassigned"}</td>
                    <td>{providers || "Social"}{accountNames && <small>{accountNames}</small>}</td>
                    <td><span className={`badge ${i.status === "published" ? "green" : i.status === "approved" || i.status === "scheduled" ? "blue" : "amber"}`}>{i.status}</span></td>
                    <td>{i.scheduled_at ? new Date(i.scheduled_at).toLocaleString("en-AE") : "Not scheduled"}</td>
                    <td><Link className="button secondary" href={`/admin/social/posts/${i.public_id}`}>Review post</Link></td>
                  </tr>;
                })}
                {!items.length && !socialItems.length && (
                  <tr>
                    <td colSpan={6} className="empty-table-state">
                      No posts found.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
          {viewing && <div className="cms-drawer-backdrop" onMouseDown={(e) => { if (e.target === e.currentTarget) setViewing(null); }}>
            <aside className="cms-drawer" role="dialog" aria-modal="true" aria-label="Marketing post details">
              <header><div><span className="kicker">MARKETING POST</span><h2>{viewing.title}</h2></div><button type="button" aria-label="Close" onClick={() => setViewing(null)}><X /></button></header>
              <div className="cms-drawer-form">
                <p><b>Channel:</b> {viewing.channel} &nbsp; <b>Status:</b> {viewing.status}</p>
                <p><b>Campaign:</b> {viewing.campaign?.name || "Unassigned"}</p>
                {viewing.subject && <p><b>Subject:</b> {viewing.subject}</p>}
                <h3>Message</h3><p style={{whiteSpace: "pre-wrap"}}>{viewing.body}</p>
                {viewing.media?.brief && <><h3>AI brief</h3><p>{viewing.media.brief}</p></>}
                {viewing.media?.asset_id ? <><h3>Image</h3><img src={`/backend/api/v1/media/${encodeURIComponent(viewing.media.asset_id)}/file`} alt="Attached post image" style={{maxWidth: "100%", height: "auto", borderRadius: 8}} /></> : <p>No image attached.</p>}
                {viewing.media?.social_post_id && <Link href={`/admin/social/posts/${viewing.media.social_post_id}`}>View linked social draft</Link>}
              </div>
            </aside>
          </div>}
        </div>
      </section>
    </main>
  );
}
