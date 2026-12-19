'use client';
import Link from 'next/link';
import { Bot, BookOpen, GitBranch, History, Server, Sparkles } from 'lucide-react';
import { useEffect, useState } from 'react';
import { request } from './_lib';

const links = [
  ['/admin/ai/insights', 'Operations copilot', Sparkles, 'Explainable actions from live LOGISTI records.'],
  ['/admin/ai/providers', 'Providers', Server, 'Connect Ollama and approved model providers.'],
  ['/admin/ai/agents', 'Agents', Bot, 'Create guarded assistants for operations and support.'],
  ['/admin/ai/knowledge', 'Knowledge sources', BookOpen, 'Manage approved policies, FAQs and service rules.'],
  ['/admin/ai/runs', 'Run history', History, 'Review suggestions and human handoffs.'],
  ['/admin/workflows', 'Workflows', GitBranch, 'Design triggers, approvals and automated actions.'],
] as const;

export default function AiOverviewPage() {
  const [data, setData] = useState<any>({ providers: [], agents: [], knowledge_sources: [] });
  useEffect(() => { request('/admin/ai').then(setData).catch(() => undefined); }, []);
  return <main className="cms-admin-body">
    <div className="cms-list-header"><div><span className="kicker">AI OPERATIONS</span><h1>AI control centre.</h1><p>Configure safe assistants, approved knowledge and automation handoffs for LOGISTI.</p></div></div>
    <div className="admin-hub-kpis"><div className="admin-hub-kpi"><span>Providers</span><strong>{data.providers?.length ?? 0}</strong></div><div className="admin-hub-kpi"><span>Agents</span><strong>{data.agents?.length ?? 0}</strong></div><div className="admin-hub-kpi"><span>Knowledge sources</span><strong>{data.knowledge_sources?.length ?? 0}</strong></div></div>
    <section className="ai-launch-grid">{links.map(([href, title, Icon, description]) => <Link href={href} className="ai-launch-card" key={href}><span className="ai-launch-icon"><Icon size={20}/></span><span><b>{title}</b><small>{description}</small></span><span className="ai-launch-arrow">→</span></Link>)}</section>
    <section className="panel ai-safety-note"><h2>Human-controlled by design</h2><p>AI can suggest replies, classify requests and prepare actions. Commercial decisions, availability, rates, approvals and publishing remain controlled by LOGISTI staff.</p></section>
  </main>;
}
