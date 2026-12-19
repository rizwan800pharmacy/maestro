import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { adminApi } from '../../services/adminApi';
import { Button } from '@/components/ui/button';
import { useToast } from '@/hooks/use-toast';

type SettingsState = {
  enabled: boolean;
  provider: string;
  model: string;
  endpoint_url: string;
  api_key: string;
  clear_api_key: boolean;
  confidence_threshold: number;
  handoff_on_low_confidence: boolean;
  max_auto_replies: number;
  system_prompt: string;
  business_context: string;
  allowed_topics_text: string;
  blocked_topics_text: string;
};

const defaultState: SettingsState = {
  enabled: false,
  provider: 'internal',
  model: 'internal-default',
  endpoint_url: '',
  api_key: '',
  clear_api_key: false,
  confidence_threshold: 0.7,
  handoff_on_low_confidence: true,
  max_auto_replies: 2,
  system_prompt: '',
  business_context: '',
  allowed_topics_text: '',
  blocked_topics_text: '',
};

function parseTopicLines(input: string): string[] {
  return input
    .split('\n')
    .map((line) => line.trim())
    .filter((line) => line.length > 0);
}

export default function AIBotTab() {
  const [form, setForm] = useState<SettingsState>(defaultState);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [apiKeyConfigured, setApiKeyConfigured] = useState(false);
  const [testMessage, setTestMessage] = useState('Where is my shipment?');
  const [testResult, setTestResult] = useState<any>(null);
  const [testing, setTesting] = useState(false);
  const [logistiAgents, setLogistiAgents] = useState<any[]>([]);
  const { toast } = useToast();

  const loadSettings = async () => {
    setLoading(true);
    try {
      const response = await adminApi.getAiSettings();
      const data = response.data || {};
      setApiKeyConfigured(Boolean(data.api_key_configured));
      setForm({
        enabled: Boolean(data.enabled),
        provider: data.provider || 'internal',
        model: data.model || 'internal-default',
        endpoint_url: data.endpoint_url || '',
        api_key: '',
        clear_api_key: false,
        confidence_threshold: Number(data.confidence_threshold ?? 0.7),
        handoff_on_low_confidence: Boolean(data.handoff_on_low_confidence ?? true),
        max_auto_replies: Number(data.max_auto_replies ?? 2),
        system_prompt: data.system_prompt || '',
        business_context: data.business_context || '',
        allowed_topics_text: Array.isArray(data.allowed_topics) ? data.allowed_topics.join('\n') : '',
        blocked_topics_text: Array.isArray(data.blocked_topics) ? data.blocked_topics.join('\n') : '',
      });
    } catch (error) {
      toast({
        title: 'Error',
        description: 'Failed to load AI settings',
        variant: 'destructive',
      });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadSettings();
    adminApi.listLogistiAiAgents().then((response) => setLogistiAgents(response.data?.data || response.data || [])).catch(() => setLogistiAgents([]));
  }, []);

  const handleSave = async () => {
    setSaving(true);
    try {
      await adminApi.updateAiSettings({
        enabled: form.enabled,
        provider: form.provider,
        model: form.model,
        endpoint_url: form.endpoint_url || null,
        api_key: form.api_key || null,
        clear_api_key: form.clear_api_key,
        confidence_threshold: form.confidence_threshold,
        handoff_on_low_confidence: form.handoff_on_low_confidence,
        max_auto_replies: form.max_auto_replies,
        system_prompt: form.system_prompt || null,
        business_context: form.business_context || null,
        allowed_topics: parseTopicLines(form.allowed_topics_text),
        blocked_topics: parseTopicLines(form.blocked_topics_text),
      });
      toast({
        title: 'Saved',
        description: 'AI bot settings updated',
      });
      await loadSettings();
      setForm((prev) => ({ ...prev, api_key: '', clear_api_key: false }));
    } catch (error: any) {
      toast({
        title: 'Save failed',
        description: error?.response?.data?.message || 'Could not save AI settings',
        variant: 'destructive',
      });
    } finally {
      setSaving(false);
    }
  };

  const runTest = async () => {
    setTesting(true);
    setTestResult(null);
    try {
      const response = await adminApi.testAiReply({ message: testMessage });
      setTestResult(response.data?.result || null);
    } catch (error: any) {
      setTestResult({
        handoff: true,
        reason: error?.response?.data?.message || 'Test request failed',
      });
    } finally {
      setTesting(false);
    }
  };

  if (loading) {
    return <div className="p-4 text-slate-600">{tr("Loading AI settings...")}</div>;
  }

  return (
    <div className="space-y-6">
      <div className="rounded-lg border border-blue-200 bg-blue-50 p-4">
        <h3 className="font-semibold text-slate-900">Maestro department agents</h3>
        <p className="mt-1 text-sm text-slate-600">These Ollama-backed agents are managed in Maestro. Route each department to the matching agent.</p>
        {logistiAgents.length ? <div className="mt-3 grid gap-2 md:grid-cols-2">{logistiAgents.map((agent) => <div key={agent.id} className="rounded-md border border-blue-100 bg-white px-3 py-2"><div className="text-sm font-medium text-slate-900">{agent.name}</div><div className="text-xs text-slate-500">{(agent.departments || []).join(', ') || 'No department'} · {agent.provider || 'ollama'} / {agent.model || 'default'}</div></div>)}</div> : <div className="mt-2 text-sm text-slate-500">No Maestro agents are available yet.</div>}
      </div>
      <div className="rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
        Feature access is controlled in Filament plan features/tenant overrides. This page configures tenant AI behavior and endpoint.
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Enable AI Bot")}</span>
          <input
            type="checkbox"
            className="h-4 w-4"
            checked={form.enabled}
            onChange={(e) => setForm((prev) => ({ ...prev, enabled: e.target.checked }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Provider")}</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.provider}
            onChange={(e) => setForm((prev) => ({ ...prev, provider: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Model")}</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.model}
            onChange={(e) => setForm((prev) => ({ ...prev, model: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Endpoint URL")}</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            placeholder="http://ai-service:9000/reply"
            value={form.endpoint_url}
            onChange={(e) => setForm((prev) => ({ ...prev, endpoint_url: e.target.value }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">
            {tr("API Key")} {apiKeyConfigured ? '(already configured)' : '(not configured)'}
          </span>
          <input
            type="password"
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            placeholder="Leave blank to keep current key"
            value={form.api_key}
            onChange={(e) => setForm((prev) => ({ ...prev, api_key: e.target.value }))}
          />
          <label className="mt-2 flex items-center gap-2 text-xs text-slate-600">
            <input
              type="checkbox"
              checked={form.clear_api_key}
              onChange={(e) => setForm((prev) => ({ ...prev, clear_api_key: e.target.checked }))}
            />
            {tr("Clear saved API key")}
          </label>
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Confidence Threshold (0-1)</span>
          <input
            type="number"
            min={0}
            max={1}
            step={0.01}
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.confidence_threshold}
            onChange={(e) => setForm((prev) => ({ ...prev, confidence_threshold: Number(e.target.value) }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Max Auto Replies")}</span>
          <input
            type="number"
            min={1}
            max={10}
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.max_auto_replies}
            onChange={(e) => setForm((prev) => ({ ...prev, max_auto_replies: Number(e.target.value) }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">Handoff On Low Confidence</span>
          <input
            type="checkbox"
            className="h-4 w-4"
            checked={form.handoff_on_low_confidence}
            onChange={(e) => setForm((prev) => ({ ...prev, handoff_on_low_confidence: e.target.checked }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">System Prompt</span>
          <textarea
            className="min-h-24 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.system_prompt}
            onChange={(e) => setForm((prev) => ({ ...prev, system_prompt: e.target.value }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">Business Context</span>
          <textarea
            className="min-h-24 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.business_context}
            onChange={(e) => setForm((prev) => ({ ...prev, business_context: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Allowed Topics (one per line)</span>
          <textarea
            className="min-h-24 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.allowed_topics_text}
            onChange={(e) => setForm((prev) => ({ ...prev, allowed_topics_text: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Blocked Topics (one per line)</span>
          <textarea
            className="min-h-24 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.blocked_topics_text}
            onChange={(e) => setForm((prev) => ({ ...prev, blocked_topics_text: e.target.value }))}
          />
        </label>
      </div>

      <div className="flex items-center gap-3">
        <Button onClick={handleSave} disabled={saving}>
          {saving ? 'Saving...' : 'Save AI Settings'}
        </Button>
      </div>

      <div className="rounded-lg border border-slate-200 bg-slate-50 p-4">
        <h3 className="mb-2 text-sm font-semibold text-slate-800">Test AI Reply</h3>
        <textarea
          className="min-h-20 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
          value={testMessage}
          onChange={(e) => setTestMessage(e.target.value)}
        />
        <div className="mt-3 flex items-center gap-3">
          <Button variant="outline" onClick={runTest} disabled={testing || testMessage.trim() === ''}>
            {testing ? 'Testing...' : 'Run Test'}
          </Button>
        </div>
        {testResult && (
          <pre className="mt-3 overflow-auto rounded-md bg-white p-3 text-xs text-slate-700">
            {JSON.stringify(testResult, null, 2)}
          </pre>
        )}
      </div>
    </div>
  );
}

