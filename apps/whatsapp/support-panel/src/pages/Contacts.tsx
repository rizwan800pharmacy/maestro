import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, BadgeCheck, Search, User, Users } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';

const Contacts = () => {
  const [contacts, setContacts] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');

  useEffect(() => {
    const run = async () => {
      setLoading(true);
      try {
        const data = await api.listContacts();
        setContacts(Array.isArray(data) ? data : []);
      } finally {
        setLoading(false);
      }
    };
    run();
  }, []);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return contacts;
    return contacts.filter((c: any) =>
      [c.name, c.lastname, c.phone_e164, c.wa_id].some((v) =>
        String(v || '').toLowerCase().includes(q)
      )
    );
  }, [contacts, search]);

  const activeCount = useMemo(
    () => filtered.filter((c: any) => (c.status || 'active').toLowerCase() === 'active').length,
    [filtered]
  );

  return (
    <div className="min-h-screen bg-gradient-to-br from-sky-50 via-background to-emerald-50 p-4 md:p-6">
      <div className="w-full space-y-5">
        <div className="rounded-2xl border border-sky-100 bg-white/80 backdrop-blur-sm p-4 md:p-6 shadow-sm">
          <div className="flex items-center justify-between gap-3">
            <div className="flex items-center gap-3">
              <Link to="/dashboard">
                <Button variant="outline" size="sm" className="bg-white">
                  <ArrowLeft className="w-4 h-4 mr-2" />
                  {tr("Back")}
                </Button>
              </Link>
              <div>
                <h1 className="text-xl md:text-2xl font-semibold text-slate-800">Contacts</h1>
                <p className="text-xs md:text-sm text-slate-500">Search and manage your CRM people directory</p>
              </div>
            </div>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
            <div className="rounded-xl border border-sky-100 bg-gradient-to-br from-sky-100 to-sky-50 p-3">
              <div className="flex items-center gap-2 text-sky-700 text-xs uppercase tracking-wide">Total Contacts</div>
              <div className="mt-1 text-2xl font-semibold text-sky-900">{filtered.length}</div>
            </div>
            <div className="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-100 to-emerald-50 p-3">
              <div className="flex items-center gap-2 text-emerald-700 text-xs uppercase tracking-wide">
                <BadgeCheck className="w-4 h-4" />
                {tr("Active")}
              </div>
              <div className="mt-1 text-2xl font-semibold text-emerald-900">{activeCount}</div>
            </div>
            <div className="rounded-xl border border-violet-100 bg-gradient-to-br from-violet-100 to-violet-50 p-3">
              <div className="flex items-center gap-2 text-violet-700 text-xs uppercase tracking-wide">
                <Users className="w-4 h-4" />
                Filtered
              </div>
              <div className="mt-1 text-2xl font-semibold text-violet-900">{filtered.length}</div>
            </div>
          </div>
        </div>

        <div className="relative max-w-md">
          <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search by name, phone, or WhatsApp ID..."
            className="w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 py-2.5 text-sm shadow-sm"
          />
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
          <div className="grid grid-cols-12 bg-slate-50 px-4 py-3 text-xs font-semibold text-slate-600">
            <div className="col-span-4">{tr("Name")}</div>
            <div className="col-span-3">{tr("Phone")}</div>
            <div className="col-span-3">WhatsApp ID</div>
            <div className="col-span-2">{tr("Status")}</div>
          </div>
          {loading ? (
            <div className="p-6 text-sm text-muted-foreground">{tr("Loading contacts...")}</div>
          ) : filtered.length === 0 ? (
            <div className="p-10 text-center text-sm text-muted-foreground">
              <div className="mx-auto mb-3 w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center">
                <User className="w-5 h-5" />
              </div>
              {tr("No contacts found")}
            </div>
          ) : (
            filtered.map((c: any) => {
              const fullName = [c.name, c.lastname].filter(Boolean).join(' ') || `Contact #${c.id}`;
              const status = (c.status || 'active').toLowerCase();
              return (
                <div key={c.id} className="grid grid-cols-12 px-4 py-3 text-sm border-t border-slate-100 hover:bg-slate-50/70 transition-colors">
                  <div className="col-span-4 truncate flex items-center gap-2">
                    <div className="w-8 h-8 rounded-full bg-gradient-to-br from-sky-100 to-indigo-100 text-sky-700 text-xs font-semibold flex items-center justify-center">
                      {fullName.slice(0, 1).toUpperCase()}
                    </div>
                    <span className="truncate">{fullName}</span>
                  </div>
                  <div className="col-span-3 truncate">{c.phone_e164 || '-'}</div>
                  <div className="col-span-3 truncate">{c.wa_id || '-'}</div>
                  <div className="col-span-2 truncate">
                    <span className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${
                      status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'
                    }`}>
                      {status}
                    </span>
                  </div>
                </div>
              );
            })
          )}
        </div>
      </div>
    </div>
  );
};

export default Contacts;
