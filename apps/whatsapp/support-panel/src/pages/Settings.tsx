import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowLeft,
  Bell,
  CheckCircle2,
  Globe2,
  Lock,
  MessageSquareText,
  RefreshCcw,
  Save,
  Settings2,
  Sparkles,
  Volume2,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useToast } from '@/hooks/use-toast';

type AppSettings = {
  desktopNotifications: boolean;
  soundNotifications: boolean;
  emailNotifications: boolean;
  newMessageNotifications: boolean;
  assignmentNotifications: boolean;
  compactMode: boolean;
  showAvatars: boolean;
  typingIndicator: boolean;
  readReceipts: boolean;
  maxConcurrentChats: '3' | '5' | '10';
  language: 'en' | 'ar' | 'ur';
  timezone: string;
  dateFormat: 'DD/MM/YYYY' | 'MM/DD/YYYY' | 'YYYY-MM-DD';
  activityStatus: boolean;
  dataCollection: boolean;
};

const STORAGE_KEY = 'realcrm.settings.v1';

const defaultSettings: AppSettings = {
  desktopNotifications: true,
  soundNotifications: true,
  emailNotifications: false,
  newMessageNotifications: true,
  assignmentNotifications: true,
  compactMode: false,
  showAvatars: true,
  typingIndicator: true,
  readReceipts: true,
  maxConcurrentChats: '5',
  language: 'en',
  timezone: 'Asia/Dubai',
  dateFormat: 'DD/MM/YYYY',
  activityStatus: true,
  dataCollection: false,
};

const safeLoadSettings = (): AppSettings => {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return defaultSettings;
    const parsed = JSON.parse(raw);
    return { ...defaultSettings, ...parsed };
  } catch {
    return defaultSettings;
  }
};

const Settings = () => {
  const { toast } = useToast();
  const [settings, setSettings] = useState<AppSettings>(defaultSettings);

  useEffect(() => {
    setSettings(safeLoadSettings());
  }, []);

  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
  }, [settings]);

  const updateSetting = <K extends keyof AppSettings>(key: K, value: AppSettings[K]) => {
    setSettings((prev) => ({ ...prev, [key]: value }));
  };

  const handleDesktopNotifications = async (checked: boolean) => {
    if (checked && 'Notification' in window) {
      const result = await Notification.requestPermission();
      if (result !== 'granted') {
        toast({
          title: 'Permission blocked',
          description: 'Browser notification permission is required to enable desktop alerts.',
          variant: 'destructive',
        });
        updateSetting('desktopNotifications', false);
        return;
      }
    }
    updateSetting('desktopNotifications', checked);
  };

  const testSound = () => {
    try {
      const ctx = new (window.AudioContext || (window as any).webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 880;
      gain.gain.value = 0.05;
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.12);
      toast({ title: 'Sound test', description: 'Notification tone played.' });
    } catch {
      toast({ title: 'Sound test failed', description: 'Your browser blocked audio playback.', variant: 'destructive' });
    }
  };

  const resetDefaults = () => {
    setSettings(defaultSettings);
    toast({ title: 'Defaults restored', description: 'All settings were reset to default values.' });
  };

  const datePreview = useMemo(() => {
    const now = new Date();
    if (settings.dateFormat === 'MM/DD/YYYY') return now.toLocaleDateString('en-US');
    if (settings.dateFormat === 'YYYY-MM-DD') return now.toISOString().slice(0, 10);
    return now.toLocaleDateString('en-GB');
  }, [settings.dateFormat]);

  return (
    <div className="min-h-screen bg-gradient-to-br from-sky-50 via-cyan-50 to-fuchsia-50 p-4 md:p-6">
      <div className="w-full space-y-5">
        <div className="relative overflow-hidden rounded-2xl border border-sky-200/70 bg-gradient-to-r from-sky-100 via-cyan-50 to-fuchsia-100 p-4 md:p-6 shadow-sm">
          <div className="absolute inset-0 pointer-events-none opacity-40 [background-image:radial-gradient(circle_at_15%_20%,#38bdf8_0,transparent_35%),radial-gradient(circle_at_85%_25%,#d946ef_0,transparent_35%)]" />
          <div className="relative flex items-center justify-between gap-3 flex-wrap">
            <div className="flex items-center gap-3">
              <Link to="/dashboard">
                <Button variant="outline" size="sm" className="bg-white/90 border-sky-200 hover:bg-white">
                  <ArrowLeft className="w-4 h-4 mr-2" />
                  {tr("Back")}
                </Button>
              </Link>
              <div>
                <h1 className="text-xl md:text-2xl font-semibold text-slate-800">Workspace Settings</h1>
                <p className="text-xs md:text-sm text-slate-600">Preferences are saved automatically for this browser session.</p>
              </div>
            </div>
            <div className="inline-flex items-center gap-2 rounded-full bg-white/80 border border-fuchsia-200 px-3 py-1 text-xs font-medium text-fuchsia-700">
              <Sparkles className="w-3.5 h-3.5" />
              Real CRM Config
            </div>
          </div>
        </div>

        <div className="grid grid-cols-1 xl:grid-cols-[340px_1fr] gap-4">
          <div className="rounded-2xl border border-sky-100 bg-white/85 backdrop-blur-sm p-5 shadow-sm h-fit">
            <div className="text-xs uppercase tracking-wide text-slate-500 mb-2">{tr("Status")}</div>
            <div className="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm text-emerald-700">
              <CheckCircle2 className="w-4 h-4" />
              Settings Active
            </div>
            <div className="mt-4 space-y-2 text-xs text-slate-600">
              <p>Language: <span className="font-medium uppercase">{settings.language}</span></p>
              <p>Timezone: <span className="font-medium">{settings.timezone}</span></p>
              <p>Date Preview: <span className="font-medium">{datePreview}</span></p>
            </div>
            <div className="mt-4 flex flex-col gap-2">
              <Button variant="outline" className="justify-start" onClick={testSound}>
                <Volume2 className="w-4 h-4 mr-2" />
                Test Sound
              </Button>
              <Button variant="outline" className="justify-start" onClick={resetDefaults}>
                <RefreshCcw className="w-4 h-4 mr-2" />
                Reset Defaults
              </Button>
            </div>
          </div>

          <div className="space-y-4">
            <section className="rounded-2xl border border-slate-200 bg-white/90 backdrop-blur-sm p-4 md:p-6 shadow-sm">
              <h2 className="text-base font-semibold text-slate-800 flex items-center gap-2 mb-4">
                <Bell className="w-4 h-4 text-sky-600" />
                {tr("Notifications")}
              </h2>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                <SettingSwitch label="Desktop Notifications" checked={settings.desktopNotifications} onChange={handleDesktopNotifications} />
                <SettingSwitch label="Sound Notifications" checked={settings.soundNotifications} onChange={(v) => updateSetting('soundNotifications', v)} />
                <SettingSwitch label="Email Notifications" checked={settings.emailNotifications} onChange={(v) => updateSetting('emailNotifications', v)} />
                <SettingSwitch label="New Message Alerts" checked={settings.newMessageNotifications} onChange={(v) => updateSetting('newMessageNotifications', v)} />
                <SettingSwitch label="Assignment Alerts" checked={settings.assignmentNotifications} onChange={(v) => updateSetting('assignmentNotifications', v)} />
              </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white/90 backdrop-blur-sm p-4 md:p-6 shadow-sm">
              <h2 className="text-base font-semibold text-slate-800 flex items-center gap-2 mb-4">
                <MessageSquareText className="w-4 h-4 text-cyan-600" />
                Chat Preferences
              </h2>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                <SettingSwitch label="Compact Mode" checked={settings.compactMode} onChange={(v) => updateSetting('compactMode', v)} />
                <SettingSwitch label="Show Avatars" checked={settings.showAvatars} onChange={(v) => updateSetting('showAvatars', v)} />
                <SettingSwitch label="Typing Indicator" checked={settings.typingIndicator} onChange={(v) => updateSetting('typingIndicator', v)} />
                <SettingSwitch label="Read Receipts" checked={settings.readReceipts} onChange={(v) => updateSetting('readReceipts', v)} />
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 md:col-span-2">
                  <label className="text-xs text-slate-500">Max Concurrent Chats</label>
                  <Select value={settings.maxConcurrentChats} onValueChange={(v) => updateSetting('maxConcurrentChats', v as AppSettings['maxConcurrentChats'])}>
                    <SelectTrigger className="mt-1 bg-white">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="3">3</SelectItem>
                      <SelectItem value="5">5</SelectItem>
                      <SelectItem value="10">10</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white/90 backdrop-blur-sm p-4 md:p-6 shadow-sm">
              <h2 className="text-base font-semibold text-slate-800 flex items-center gap-2 mb-4">
                <Globe2 className="w-4 h-4 text-indigo-600" />
                Region & Format
              </h2>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
                  <label className="text-xs text-slate-500">{tr("Language")}</label>
                  <Select value={settings.language} onValueChange={(v) => updateSetting('language', v as AppSettings['language'])}>
                    <SelectTrigger className="mt-1 bg-white">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="en">English</SelectItem>
                      <SelectItem value="ar">{tr("Arabic")}</SelectItem>
                      <SelectItem value="ur">Urdu</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
                  <label className="text-xs text-slate-500">{tr("Timezone")}</label>
                  <Select value={settings.timezone} onValueChange={(v) => updateSetting('timezone', v)}>
                    <SelectTrigger className="mt-1 bg-white">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="Asia/Dubai">Asia/Dubai</SelectItem>
                      <SelectItem value="UTC">UTC</SelectItem>
                      <SelectItem value="Asia/Karachi">Asia/Karachi</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
                  <label className="text-xs text-slate-500">Date Format</label>
                  <Select value={settings.dateFormat} onValueChange={(v) => updateSetting('dateFormat', v as AppSettings['dateFormat'])}>
                    <SelectTrigger className="mt-1 bg-white">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="DD/MM/YYYY">DD/MM/YYYY</SelectItem>
                      <SelectItem value="MM/DD/YYYY">MM/DD/YYYY</SelectItem>
                      <SelectItem value="YYYY-MM-DD">YYYY-MM-DD</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>
            </section>

            <section className="rounded-2xl border border-slate-200 bg-white/90 backdrop-blur-sm p-4 md:p-6 shadow-sm">
              <h2 className="text-base font-semibold text-slate-800 flex items-center gap-2 mb-4">
                <Lock className="w-4 h-4 text-fuchsia-600" />
                Privacy
              </h2>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                <SettingSwitch label="Show Activity Status" checked={settings.activityStatus} onChange={(v) => updateSetting('activityStatus', v)} />
                <SettingSwitch label="Usage Data Collection" checked={settings.dataCollection} onChange={(v) => updateSetting('dataCollection', v)} />
              </div>
            </section>

            <div className="flex justify-end">
              <Button className="bg-gradient-to-r from-sky-600 to-fuchsia-600 hover:from-sky-700 hover:to-fuchsia-700 text-white" onClick={() => toast({ title: 'Saved', description: 'All settings are already synced locally.' })}>
                <Save className="w-4 h-4 mr-2" />
                Save Settings
              </Button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

function SettingSwitch({
  label,
  checked,
  onChange,
}: {
  label: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
}) {
  return (
    <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 flex items-center justify-between gap-3">
      <span className="text-sm text-slate-700">{label}</span>
      <Switch checked={checked} onCheckedChange={onChange} />
    </div>
  );
}

export default Settings;
