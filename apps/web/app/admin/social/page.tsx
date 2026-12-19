"use client";

import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { ArrowRight, Plus, RefreshCw, Share2 } from "lucide-react";

type Account = {
  public_id: string;
  provider: string;
  name: string;
  status: string;
  provider_account_id?: string;
};
type Session = { token: string; organization: { id: string; name: string } };
type Post = { public_id: string; title: string; status: string; variants: { account?: { name: string } }[] };

export default function SocialPage() {
  const [session, setSession] = useState<Session | null>(null);
  const [accounts, setAccounts] = useState<Account[]>([]);
  const [posts, setPosts] = useState<Post[]>([]);
  const [notice, setNotice] = useState("");
  const [busy, setBusy] = useState(false);

  const api = useCallback(
    async (path: string, current: Session, init: RequestInit = {}) => {
      const response = await fetch(`/backend/api/v1${path}`, {
        ...init,
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${current.token}`,
          "X-Organization-ID": current.organization.id,
          ...(init.headers || {}),
        },
      });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok)
        throw new Error(
          Object.values(payload.errors ?? {})
            .flat()
            .join(" ") ||
            payload.message ||
            "Request failed.",
        );
      return payload;
    },
    [],
  );

  const load = useCallback(
    async (current: Session) => {
      setBusy(true);
      setNotice("");
      try {
        const payload = await api("/admin/social/accounts", current);
        setAccounts(payload.data ?? []);
        const drafts = await api("/admin/social/posts", current);
        setPosts(drafts.data ?? []);
      } catch (error) {
        setNotice(
          error instanceof Error
            ? error.message
            : "Unable to load social accounts.",
        );
      } finally {
        setBusy(false);
      }
    },
    [api],
  );

  useEffect(() => {
    const raw = sessionStorage.getItem("logisti-cms-session");
    if (!raw) return;
    try {
      const current = JSON.parse(raw) as Session;
      setSession(current);
      void load(current);
    } catch {
      setNotice(
        "Your administration session is invalid. Please sign in again.",
      );
    }
  }, [load]);

  if (!session)
    return (
      <main className="cms-admin-login">
        <Link className="button primary" href="/admin/cms">
          Sign in to administration
        </Link>
      </main>
    );

  return (
    <main className="cms-admin"><div style={{padding:"16px 24px"}}><Link href="/admin/social/vehicles" className="button primary">Create vehicle post</Link></div>
      <section>
        <header>
          <div>
            <small>{session.organization.name}</small>
            <b>Social accounts</b>
          </div>
          <Link href="/admin">Administration</Link>
        </header>
        <div className="cms-admin-body">
          <div className="cms-list-header campaign-page-heading">
            <div>
              <span className="kicker">MARKETING CHANNELS</span>
              <h1>Social accounts</h1>
              <p>
                Connect and monitor the channels used by approved Maestro
                campaigns.
              </p>
            </div>
            <div className="detail-actions">
              <Link className="button secondary" href="/admin/marketing/posts">
                <ArrowRight size={16} />
                Marketing posts
              </Link>
              <Link
                className="button primary"
                href="/admin/social/accounts/create"
              >
                <Plus size={16} />
                Connect account
              </Link>
            </div>
          </div>
          {notice && <div className="cms-notice">{notice}</div>}
          <div className="cms-table-card social-table" style={{ marginBottom: 24 }}>
            <div className="campaign-list-toolbar"><span className="table-toolbar-title">Social posts</span><Link className="button secondary" href="/admin/social/posts/create"><Plus size={16} />Create social post</Link></div>
            {posts.length ? <table><thead><tr><th>Post</th><th>Accounts</th><th>Status</th><th>Review</th></tr></thead><tbody>{posts.map((post) => <tr key={post.public_id}><td><b>{post.title}</b></td><td>{post.variants.map((variant) => variant.account?.name).filter(Boolean).join(', ')}</td><td>{post.status}</td><td><Link className="admin-record-link" href={`/admin/social/posts/${post.public_id}`}>View post</Link></td></tr>)}</tbody></table> : <div className="empty-table-state">No social posts yet.</div>}
          </div>
          <div className="cms-table-card social-table">
            <div className="campaign-list-toolbar">
              <div>
                <span className="table-toolbar-title">Connected channels</span>
                <small>
                  {accounts.length} account{accounts.length === 1 ? "" : "s"}{" "}
                  available for campaign publishing.
                </small>
              </div>
              <button
                className="button secondary"
                onClick={() => void load(session)}
                disabled={busy}
              >
                <RefreshCw size={16} />
                Refresh
              </button>
            </div>
            <div className="cms-notice" style={{ margin: "0 18px 18px" }}>
              Create, approve and publish content from{" "}
              <Link href="/admin/marketing/posts">Marketing → Posts</Link>.
              Website editorial content remains in{" "}
              <Link href="/admin/cms?tab=posts">CMS → Website posts</Link>.
            </div>
            {accounts.length === 0 ? (
              <div className="empty-table-state">
                <Share2 size={26} />
                <b>No social accounts connected</b>
                <span>
                  Connect Facebook, Instagram or another supported channel to
                  enable publishing.
                </span>
                <Link
                  className="button primary"
                  href="/admin/social/accounts/create"
                >
                  <Plus size={16} />
                  Connect account
                </Link>
              </div>
            ) : (
              <table>
                <thead>
                  <tr>
                    <th>Account</th>
                    <th>Provider</th>
                    <th>Account ID</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  {accounts.map((account) => (
                    <tr key={account.public_id}>
                      <td>
                        <b>{account.name}</b>
                      </td>
                      <td>{account.provider}</td>
                      <td>{account.provider_account_id || "—"}</td>
                      <td>
                        <span
                          className={`badge ${account.status === "connected" ? "green" : "amber"}`}
                        >
                          {account.status}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>
      </section>
    </main>
  );
}
