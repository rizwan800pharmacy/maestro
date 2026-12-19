import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, ClipboardCheck, Flame, ListChecks } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';

const Activities = () => {
  const [activities, setActivities] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [mineOnly, setMineOnly] = useState(false);
  const [title, setTitle] = useState('');
  const [dueAt, setDueAt] = useState('');

  const load = async () => {
    setLoading(true);
    try {
      const response = await api.listActivities({ mine: mineOnly ? 1 : 0, per_page: 200 });
      setActivities(Array.isArray(response?.data) ? response.data : []);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, [mineOnly]);

  const create = async () => {
    if (!title.trim() || !dueAt) return;
    await api.createActivity({
      type: 'follow_up',
      title: title.trim(),
      due_at: new Date(dueAt).toISOString(),
    });
    setTitle('');
    setDueAt('');
    await load();
  };

  const complete = async (activityId: number) => {
    await api.completeActivity(activityId);
    await load();
  };

  const completedCount = activities.filter((a: any) => a.status === 'completed').length;
  const openCount = activities.length - completedCount;

  return (
    <div className="min-h-screen bg-gradient-to-br from-amber-50 via-background to-rose-50 p-4 md:p-6">
      <div className="w-full space-y-5">
        <div className="rounded-2xl border border-amber-100 bg-white/80 backdrop-blur-sm shadow-sm p-4 md:p-6">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div className="md:col-span-2">
              <div className="flex items-center gap-3">
                <Link to="/dashboard">
                  <Button variant="outline" size="sm" className="bg-white">
                    <ArrowLeft className="w-4 h-4 mr-2" />
                    {tr("Back")}
                  </Button>
                </Link>
                <div>
                  <h1 className="text-xl md:text-2xl font-semibold text-slate-800">Activities</h1>
                  <p className="text-xs md:text-sm text-slate-500">Track tasks, follow-ups, and team execution</p>
                </div>
              </div>
            </div>
            <div className="flex items-end justify-end">
              <label className="text-xs flex items-center gap-2 bg-white rounded-lg px-3 py-2 border border-slate-200">
                <input type="checkbox" checked={mineOnly} onChange={(e) => setMineOnly(e.target.checked)} />
                Mine only
              </label>
            </div>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
            <div className="rounded-xl border border-sky-100 bg-gradient-to-br from-sky-100 to-sky-50 p-3">
              <div className="text-xs text-sky-700 uppercase tracking-wide flex items-center gap-2"><ListChecks className="w-4 h-4" /> Total</div>
              <div className="text-2xl font-semibold text-sky-900 mt-1">{activities.length}</div>
            </div>
            <div className="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-100 to-amber-50 p-3">
              <div className="text-xs text-amber-700 uppercase tracking-wide flex items-center gap-2"><Flame className="w-4 h-4" /> {tr("Open")}</div>
              <div className="text-2xl font-semibold text-amber-900 mt-1">{openCount}</div>
            </div>
            <div className="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-100 to-emerald-50 p-3">
              <div className="text-xs text-emerald-700 uppercase tracking-wide flex items-center gap-2"><ClipboardCheck className="w-4 h-4" /> {tr("Completed")}</div>
              <div className="text-2xl font-semibold text-emerald-900 mt-1">{completedCount}</div>
            </div>
          </div>
        </div>

        <div className="rounded-2xl border border-slate-200 p-4 bg-white shadow-sm space-y-3">
          <div className="text-sm font-semibold text-slate-700">Create Activity</div>
          <input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="Activity title"
            className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
          />
          <input
            type="datetime-local"
            value={dueAt}
            onChange={(e) => setDueAt(e.target.value)}
            className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
          />
          <Button size="sm" className="bg-rose-600 hover:bg-rose-700" onClick={create} disabled={!title.trim() || !dueAt}>Add Activity</Button>
        </div>

        <div className="rounded-2xl border border-slate-200 overflow-hidden bg-white shadow-sm">
          <div className="grid grid-cols-12 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600">
            <div className="col-span-4">{tr("Title")}</div>
            <div className="col-span-3">{tr("Due")}</div>
            <div className="col-span-2">{tr("Status")}</div>
            <div className="col-span-3">Action</div>
          </div>
          {loading ? (
            <div className="p-4 text-sm text-muted-foreground">Loading activities...</div>
          ) : activities.length === 0 ? (
            <div className="p-4 text-sm text-muted-foreground">No activities</div>
          ) : (
            activities.map((a: any) => (
              <div key={a.id} className="grid grid-cols-12 px-3 py-2 text-sm border-t border-slate-100 hover:bg-slate-50/60 transition-colors">
                <div className="col-span-4 truncate">{a.title}</div>
                <div className="col-span-3 truncate">{a.due_at ? new Date(a.due_at).toLocaleString() : '-'}</div>
                <div className="col-span-2">
                  <span className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${
                    a.status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'
                  }`}>
                    {a.status}
                  </span>
                </div>
                <div className="col-span-3">
                  {a.status !== 'completed' && (
                    <Button size="sm" variant="outline" className="h-7 text-xs" onClick={() => complete(Number(a.id))}>
                      <CheckCircle2 className="w-3 h-3 mr-1" />
                      Complete
                    </Button>
                  )}
                </div>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
};

export default Activities;
