"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import { ArrowLeft, Plus } from "lucide-react";
import AccountRegions from './AccountRegions';
type Account = {
  public_id: string;
  provider: string;
  name: string;
  status: string;
  provider_account_id?: string;
  oauth_token_expires_at?: string | null;
  is_global: boolean;
  market_codes: string[] | null;
  default_language: string | null;
  default_currency: string | null;
  default_timezone: string | null;
};
type Session = { token: string; organization: { id: string; name: string } };
export default function SocialAccountsPage() {
  const [accounts, setAccounts] = useState<Account[]>([]);
  const [error, setError] = useState("");
  const [linkedinStatus, setLinkedinStatus] = useState("");
  useEffect(() => {
    const result = new URLSearchParams(location.search).get("linkedin");
    if (result) setLinkedinStatus(result === "connected" ? "LinkedIn page connected." : `LinkedIn connection was not completed (${result.replaceAll("_", " ")}). Please check access and try again.`);
    const raw = sessionStorage.getItem("logisti-cms-session");
    const session = raw ? (JSON.parse(raw) as Session) : null;
    if (!session) {
      setError("Sign in to administration.");
      return;
    }
    fetch("/backend/api/v1/admin/social/accounts", {
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${session.token}`,
        "X-Organization-ID": session.organization.id,
      },
    })
      .then(async (response) => {
        const payload = await response.json();
        if (!response.ok)
          throw new Error(payload.message || "Unable to load accounts.");
        setAccounts(payload.data || []);
      })
      .catch((reason) =>
        setError(
          reason instanceof Error ? reason.message : "Unable to load accounts.",
        ),
      );
  }, []);
  if (error)
    return (
      <main className="cms-admin-login">
        <p>{error}</p>
      </main>
    );
  return (
    <main className="cms-admin">
      <section>
        <header>
          <div>
            <small>Maestro Rent a Car</small>
            <b>Social accounts</b>
          </div>
          <Link href="/admin/marketing/posts">
            <ArrowLeft size={16} />
            Marketing posts
          </Link>
        </header>
        <div className="cms-admin-body">
          <div className="cms-list-header">
            <div>
              <span className="kicker">MARKETING DISTRIBUTION</span>
              <h1>Connected accounts</h1>
              <p>
                Connect official provider accounts using encrypted credential
                references.
              </p>
            </div>
            <Link className="button secondary" href="/admin/social/linkedin">Connect LinkedIn</Link>
            <Link
              className="button primary"
              href="/admin/social/accounts/create"
            >
              <Plus size={16} />
              Connect account
            </Link>
          </div>
          {linkedinStatus && <div className="cms-notice" role="status">{linkedinStatus}</div>}
          <div className="cms-table-card">
            <table>
              <thead>
                <tr>
                  <th>Account</th>
                  <th>Provider</th>
                  <th>Provider ID</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                {accounts.map((account) => (
                  <tr key={account.public_id}>
                    <td>
                      <b>{account.name}</b>
                      <AccountRegions account={account} onSaved={updated => setAccounts(accounts.map(a => a.public_id === updated.public_id ? {...a, ...updated} : a))}/>
                    </td>
                    <td>{account.provider}</td>
                    <td>{account.provider_account_id || "—"}</td>
                    <td>
                      <span
                        className={`badge ${account.status === "active" && !(account.oauth_token_expires_at && new Date(account.oauth_token_expires_at).getTime() <= Date.now()) ? "green" : "amber"}`}
                      >
                        {account.oauth_token_expires_at && new Date(account.oauth_token_expires_at).getTime() <= Date.now() ? "Authorization expired" : account.status}
                      </span>
                    </td>
                  </tr>
                ))}
                {accounts.length === 0 && (
                  <tr>
                    <td colSpan={4} className="empty-table-state">
                      No social accounts connected yet.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  );
}
