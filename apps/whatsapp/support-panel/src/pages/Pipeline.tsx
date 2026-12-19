import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, CircleDot, Filter, Sparkles, Clock3, MessageSquare, Package } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { api } from '@/services/http';

const Pipeline = () => {
  const [stages, setStages] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  const loadPipeline = async () => {
    setLoading(true);
    try {
      const response = await api.listPipeline();
      setStages(Array.isArray(response?.data) ? response.data : []);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadPipeline();
  }, []);

  const moveStage = async (leadId: number, toStageId: number) => {
    await api.moveLeadStage(leadId, { to_stage_id: toStageId });
    await loadPipeline();
  };

  const totalLeads = stages.reduce((sum: number, s: any) => sum + Number(s.count || 0), 0);

  const formatRelative = (value?: string | null) => {
    if (!value) return 'N/A';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'N/A';
    const diffMs = date.getTime() - Date.now();
    const absMs = Math.abs(diffMs);
    const hours = Math.round(absMs / (1000 * 60 * 60));
    if (hours < 1) return diffMs >= 0 ? 'Now' : 'Just now';
    if (hours < 24) return diffMs >= 0 ? `in ${hours}h` : `${hours}h ago`;
    const days = Math.round(hours / 24);
    return diffMs >= 0 ? `in ${days}d` : `${days}d ago`;
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-violet-50 via-background to-sky-50 p-4 md:p-6">
      <div className="w-full space-y-5">
        <div className="rounded-2xl border border-violet-100 bg-white/80 backdrop-blur-sm shadow-sm p-4 md:p-6">
          <div className="flex items-center justify-between gap-3 flex-wrap">
            <div className="flex items-center gap-3">
              <Link to="/dashboard">
                <Button variant="outline" size="sm" className="bg-white">
                  <ArrowLeft className="w-4 h-4 mr-2" />
                  {tr("Back")}
                </Button>
              </Link>
              <div>
                <h1 className="text-xl md:text-2xl font-semibold text-slate-800">Pipeline</h1>
                <p className="text-xs md:text-sm text-slate-500">Visual sales and follow-up flow by stage</p>
              </div>
            </div>
            <div className="flex items-center gap-2">
              <div className="rounded-lg border border-sky-100 bg-sky-50 px-3 py-2 text-xs text-sky-700 flex items-center gap-2">
                <Filter className="w-4 h-4" />
                {stages.length} stages
              </div>
              <div className="rounded-lg border border-violet-100 bg-violet-50 px-3 py-2 text-xs text-violet-700 flex items-center gap-2">
                <Sparkles className="w-4 h-4" />
                {totalLeads} {tr("leads")}
              </div>
            </div>
          </div>
        </div>

        {loading ? (
          <div className="text-sm text-muted-foreground">Loading pipeline...</div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-3">
            {stages.map((stage: any) => (
              <div key={stage.id} className="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div className="px-3 py-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                  <div className="text-sm font-semibold text-slate-800 flex items-center gap-2">
                    <CircleDot className="w-3.5 h-3.5 text-violet-500" />
                    {stage.name}
                  </div>
                  <div className="text-xs text-slate-500">{stage.count || 0} {tr("leads")}</div>
                </div>
                <div className="p-2 space-y-2">
                  {(stage.leads || []).map((lead: any) => (
                    <div key={lead.id} className="rounded-lg border border-slate-200 p-2.5 bg-gradient-to-br from-white to-slate-50">
                      <div className="text-xs font-semibold truncate text-slate-800">{lead.title}</div>
                      <div className="text-[11px] text-slate-500 truncate">
                        {(lead.contact?.name || '') + ' ' + (lead.contact?.lastname || '')}
                      </div>
                      <div className="mt-2 space-y-1">
                        <div className="flex items-center gap-1 text-[10px] text-slate-500">
                          <MessageSquare className="w-3 h-3 text-sky-500" />
                          Last msg: {formatRelative(lead.last_message_at)}
                        </div>
                        <div className="flex items-center gap-1 text-[10px] text-slate-500">
                          <Clock3 className="w-3 h-3 text-amber-500" />
                          Next task: {formatRelative(lead.next_activity_due_at)}
                        </div>
                        <div className="flex items-center gap-2">
                          <div className="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700">
                            <Package className="w-3 h-3" />
                            Orders: {Number(lead.order_count || 0)}
                          </div>
                          <div className="inline-flex items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-1.5 py-0.5 text-[10px] font-medium text-violet-700">
                            Value: AED {Number(lead.order_value || 0).toFixed(0)}
                          </div>
                        </div>
                      </div>
                      <div className="mt-2">
                        <select
                          value={lead.stage_id}
                          onChange={(e) => moveStage(Number(lead.id), Number(e.target.value))}
                          className="w-full rounded border border-slate-200 bg-white px-2 py-1 text-[11px]"
                        >
                          {stages.map((s: any) => (
                            <option key={s.id} value={s.id}>{s.name}</option>
                          ))}
                        </select>
                      </div>
                    </div>
                  ))}
                  {(stage.leads || []).length === 0 && (
                    <div className="text-[11px] text-slate-500 text-center py-3">No leads in this stage</div>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default Pipeline;
