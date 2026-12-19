import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { useToast } from '@/hooks/use-toast';
import { adminApi } from '../../services/adminApi';

type CallSettingsState = {
  enabled: boolean;
  provider: 'aircall';
  aircall_account_id: string;
  aircall_number_id: string;
  api_base_url: string;
  dialer_mode: 'sdk' | 'tel';
  sdk_enabled: boolean;
  sdk_provider: 'aircall_everywhere' | 'custom';
  sdk_script_url: string;
  sdk_global_object: string;
  sdk_open_method: string;
  sdk_dial_method: string;
  workspace_size: 'big' | 'small' | 'auto';
  fallback_tel: boolean;
  api_token: string;
  webhook_secret: string;
  clear_api_token: boolean;
  clear_webhook_secret: boolean;
};

const defaultState: CallSettingsState = {
  enabled: false,
  provider: 'aircall',
  aircall_account_id: '',
  aircall_number_id: '',
  api_base_url: 'https://api.aircall.io/v1',
  dialer_mode: 'sdk',
  sdk_enabled: true,
  sdk_provider: 'aircall_everywhere',
  sdk_script_url: '',
  sdk_global_object: 'AircallPhone',
  sdk_open_method: 'show',
  sdk_dial_method: 'dial',
  workspace_size: 'big',
  fallback_tel: true,
  api_token: '',
  webhook_secret: '',
  clear_api_token: false,
  clear_webhook_secret: false,
};

export default function CallSettingsTab() {
  const [form, setForm] = useState<CallSettingsState>(defaultState);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [apiTokenConfigured, setApiTokenConfigured] = useState(false);
  const [webhookSecretConfigured, setWebhookSecretConfigured] = useState(false);
  const { toast } = useToast();

  const load = async () => {
    setLoading(true);
    try {
      const response = await adminApi.getCallSettings();
      const data = response.data || {};
      const settingsJson = data.settings_json || {};
      setApiTokenConfigured(Boolean(data.api_token_configured));
      setWebhookSecretConfigured(Boolean(data.webhook_secret_configured));
      setForm({
        enabled: Boolean(data.enabled),
        provider: 'aircall',
        aircall_account_id: data.aircall_account_id || '',
        aircall_number_id: data.aircall_number_id || '',
        api_base_url: data.api_base_url || 'https://api.aircall.io/v1',
        dialer_mode: settingsJson.dialer_mode === 'tel' ? 'tel' : 'sdk',
        sdk_enabled: settingsJson.sdk_enabled !== false,
        sdk_provider: settingsJson.sdk_provider === 'custom' ? 'custom' : 'aircall_everywhere',
        sdk_script_url: settingsJson.sdk_script_url || '',
        sdk_global_object: settingsJson.sdk_global_object || 'AircallPhone',
        sdk_open_method: settingsJson.sdk_open_method || 'show',
        sdk_dial_method: settingsJson.sdk_dial_method || 'dial',
        workspace_size: ['big', 'small', 'auto'].includes(settingsJson.workspace_size) ? settingsJson.workspace_size : 'big',
        fallback_tel: settingsJson.fallback_tel !== false,
        api_token: '',
        webhook_secret: '',
        clear_api_token: false,
        clear_webhook_secret: false,
      });
    } catch (error: any) {
      toast({
        title: 'Error',
        description: error?.response?.data?.message || 'Failed to load call settings',
        variant: 'destructive',
      });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, []);

  const save = async () => {
    setSaving(true);
    try {
      await adminApi.updateCallSettings({
        enabled: form.enabled,
        provider: form.provider,
        aircall_account_id: form.aircall_account_id || null,
        aircall_number_id: form.aircall_number_id || null,
        api_base_url: form.api_base_url || null,
        settings_json: {
          dialer_mode: form.dialer_mode,
          sdk_enabled: form.sdk_enabled,
          sdk_provider: form.sdk_provider,
          sdk_script_url: form.sdk_script_url || '',
          sdk_global_object: form.sdk_global_object || 'AircallPhone',
          sdk_open_method: form.sdk_open_method || 'show',
          sdk_dial_method: form.sdk_dial_method || 'dial',
          workspace_size: form.workspace_size || 'big',
          fallback_tel: form.fallback_tel,
        },
        api_token: form.api_token || null,
        webhook_secret: form.webhook_secret || null,
        clear_api_token: form.clear_api_token,
        clear_webhook_secret: form.clear_webhook_secret,
      });

      toast({
        title: 'Saved',
        description: 'Call settings updated successfully',
      });
      await load();
      setForm((prev) => ({
        ...prev,
        api_token: '',
        webhook_secret: '',
        clear_api_token: false,
        clear_webhook_secret: false,
      }));
    } catch (error: any) {
      toast({
        title: 'Save failed',
        description: error?.response?.data?.message || 'Could not save call settings',
        variant: 'destructive',
      });
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <div className="p-4 text-slate-600">Loading call settings...</div>;
  }

  return (
    <div className="space-y-6">
      <div className="rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
        Membership access is controlled in Filament plan features/tenant overrides using <b>OMNI_VOICE_AIRCALL</b>.
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Enable Calls</span>
          <input
            type="checkbox"
            className="h-4 w-4"
            checked={form.enabled}
            onChange={(e) => setForm((prev) => ({ ...prev, enabled: e.target.checked }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">{tr("Provider")}</span>
          <input className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm bg-slate-50" value="aircall" disabled />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Aircall Account ID</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.aircall_account_id}
            onChange={(e) => setForm((prev) => ({ ...prev, aircall_account_id: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Aircall Number ID</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.aircall_number_id}
            onChange={(e) => setForm((prev) => ({ ...prev, aircall_number_id: e.target.value }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">API Base URL</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.api_base_url}
            onChange={(e) => setForm((prev) => ({ ...prev, api_base_url: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Dialer Mode</span>
          <select
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.dialer_mode}
            onChange={(e) => setForm((prev) => ({ ...prev, dialer_mode: e.target.value as 'sdk' | 'tel' }))}
          >
            <option value="sdk">SDK Dialer</option>
            <option value="tel">Browser tel: fallback</option>
          </select>
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">SDK Provider</span>
          <select
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.sdk_provider}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_provider: e.target.value as 'aircall_everywhere' | 'custom' }))}
          >
            <option value="aircall_everywhere">Aircall Everywhere (Recommended)</option>
            <option value="custom">Custom SDK</option>
          </select>
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Enable SDK</span>
          <input
            type="checkbox"
            className="h-4 w-4"
            checked={form.sdk_enabled}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_enabled: e.target.checked }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">SDK Script URL</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            placeholder="https://.../sdk.js"
            value={form.sdk_script_url}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_script_url: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Workspace Size</span>
          <select
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.workspace_size}
            onChange={(e) => setForm((prev) => ({ ...prev, workspace_size: e.target.value as 'big' | 'small' | 'auto' }))}
          >
            <option value="big">Big (666x376)</option>
            <option value="small">Small (600x376)</option>
            <option value="auto">Auto (100% container)</option>
          </select>
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">SDK Global Object</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.sdk_global_object}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_global_object: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">SDK Open Method</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.sdk_open_method}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_open_method: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">SDK Dial Method</span>
          <input
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            value={form.sdk_dial_method}
            onChange={(e) => setForm((prev) => ({ ...prev, sdk_dial_method: e.target.value }))}
          />
        </label>

        <label className="space-y-1">
          <span className="text-sm font-medium text-slate-700">Fallback to tel:</span>
          <input
            type="checkbox"
            className="h-4 w-4"
            checked={form.fallback_tel}
            onChange={(e) => setForm((prev) => ({ ...prev, fallback_tel: e.target.checked }))}
          />
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">
            API Token {apiTokenConfigured ? '(configured)' : '(not configured)'}
          </span>
          <input
            type="password"
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            placeholder="Leave blank to keep current token"
            value={form.api_token}
            onChange={(e) => setForm((prev) => ({ ...prev, api_token: e.target.value }))}
          />
          <label className="mt-2 flex items-center gap-2 text-xs text-slate-600">
            <input
              type="checkbox"
              checked={form.clear_api_token}
              onChange={(e) => setForm((prev) => ({ ...prev, clear_api_token: e.target.checked }))}
            />
            Clear saved API token
          </label>
        </label>

        <label className="space-y-1 md:col-span-2">
          <span className="text-sm font-medium text-slate-700">
            Webhook Secret {webhookSecretConfigured ? '(configured)' : '(not configured)'}
          </span>
          <input
            type="password"
            className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
            placeholder="Leave blank to keep current secret"
            value={form.webhook_secret}
            onChange={(e) => setForm((prev) => ({ ...prev, webhook_secret: e.target.value }))}
          />
          <label className="mt-2 flex items-center gap-2 text-xs text-slate-600">
            <input
              type="checkbox"
              checked={form.clear_webhook_secret}
              onChange={(e) => setForm((prev) => ({ ...prev, clear_webhook_secret: e.target.checked }))}
            />
            Clear saved webhook secret
          </label>
        </label>
      </div>

      <div className="flex items-center gap-3">
        <Button onClick={save} disabled={saving}>
          {saving ? 'Saving...' : 'Save Call Settings'}
        </Button>
      </div>
    </div>
  );
}
