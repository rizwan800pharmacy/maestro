import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, Clock3, RadioTower, Sparkles } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';

const Timeline = () => {
  const [contacts, setContacts] = useState<any[]>([]);
  const [contactId, setContactId] = useState<string>('');
  const [events, setEvents] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [eventsLoading, setEventsLoading] = useState(false);

  useEffect(() => {
    const run = async () => {
      setLoading(true);
      try {
        const data = await api.listContacts();
        const list = Array.isArray(data) ? data : [];
        setContacts(list);
        if (list.length > 0) {
          setContactId(String(list[0].id));
        }
      } finally {
        setLoading(false);
      }
    };
    run();
  }, []);

  useEffect(() => {
    if (!contactId) return;
    const loadEvents = async () => {
      setEventsLoading(true);
      try {
        const response = await api.getContactTimeline(contactId);
        setEvents(Array.isArray(response?.data) ? response.data : []);
      } finally {
        setEventsLoading(false);
      }
    };
    loadEvents();
  }, [contactId]);

  return (
    <div className="min-h-screen bg-gradient-to-br from-indigo-50 via-background to-cyan-50 p-4 md:p-6">
      <div className="w-full space-y-5">
        <div className="rounded-2xl border border-indigo-100 bg-white/80 backdrop-blur-sm shadow-sm p-4 md:p-6">
          <div className="flex items-center gap-3">
            <Link to="/dashboard">
              <Button variant="outline" size="sm" className="bg-white">
                <ArrowLeft className="w-4 h-4 mr-2" />
                {tr("Back")}
              </Button>
            </Link>
            <div>
              <h1 className="text-xl md:text-2xl font-semibold text-slate-800">Timeline</h1>
              <p className="text-xs md:text-sm text-slate-500">Live sequence of contact interactions and CRM events</p>
            </div>
          </div>
        </div>

        {loading ? (
          <div className="text-sm text-muted-foreground">{tr("Loading contacts...")}</div>
        ) : (
          <div className="max-w-md rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div className="text-xs font-medium text-slate-500 mb-2">Choose Contact</div>
            <select
              value={contactId}
              onChange={(e) => setContactId(e.target.value)}
              className="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-sm"
            >
              {contacts.map((c: any) => (
                <option key={c.id} value={c.id}>
                  {([c.name, c.lastname].filter(Boolean).join(' ') || `Contact #${c.id}`)}
                </option>
              ))}
            </select>
          </div>
        )}

        <div className="space-y-2">
          {eventsLoading ? (
            <div className="text-sm text-muted-foreground">Loading timeline...</div>
          ) : events.length === 0 ? (
            <div className="rounded-xl border border-slate-200 bg-white p-8 text-sm text-muted-foreground text-center shadow-sm">
              <Sparkles className="w-5 h-5 mx-auto mb-2 text-indigo-500" />
              No timeline events
            </div>
          ) : (
            <div className="relative pl-6">
              <div className="absolute left-2 top-0 bottom-0 w-px bg-gradient-to-b from-indigo-300 via-cyan-300 to-transparent" />
              {events.map((event: any) => (
                <div key={event.id} className="relative mb-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                  <span className="absolute -left-5 top-5 w-3 h-3 rounded-full bg-indigo-500 ring-4 ring-indigo-100" />
                  <div className="flex items-center justify-between gap-2">
                    <div className="text-sm font-semibold flex items-center gap-2 text-slate-800">
                      <RadioTower className="w-4 h-4 text-indigo-500" />
                      {event.type}
                    </div>
                    <div className="text-[11px] text-muted-foreground flex items-center gap-1">
                      <Clock3 className="w-3 h-3" />
                      {event.occurred_at ? new Date(event.occurred_at).toLocaleString() : '-'}
                    </div>
                  </div>
                  {event.payload_json && (
                    <pre className="mt-3 text-[11px] text-slate-600 whitespace-pre-wrap bg-slate-50 rounded-lg p-3 border border-slate-100">
                      {JSON.stringify(event.payload_json, null, 2)}
                    </pre>
                  )}
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default Timeline;
