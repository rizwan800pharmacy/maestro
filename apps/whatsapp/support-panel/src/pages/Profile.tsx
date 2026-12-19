import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, KeyRound, Mail, Save, Sparkles, User } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/hooks/use-toast';
import { api } from '@/services/http';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';

const Profile = () => {
  const { user, refreshUser } = useAuth();
  const { toast } = useToast();

  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [personalBridgeEnabled, setPersonalBridgeEnabled] = useState(false);
  const [personalBridgeStartTime, setPersonalBridgeStartTime] = useState('');
  const [personalBridgeEndTime, setPersonalBridgeEndTime] = useState('');
  const [saving, setSaving] = useState(false);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);

  useEffect(() => {
    setName(user?.name || '');
    setEmail(user?.email || '');
    setPersonalBridgeEnabled(Boolean(user?.personal_bridge_enabled));
    setPersonalBridgeStartTime((user?.personal_bridge_start_time || '').slice(0, 5));
    setPersonalBridgeEndTime((user?.personal_bridge_end_time || '').slice(0, 5));
  }, [user?.name, user?.email, user?.personal_bridge_enabled, user?.personal_bridge_start_time, user?.personal_bridge_end_time]);

  const onSave = async () => {
    setSaving(true);
    try {
      const payload: Record<string, any> = {
        name: name.trim(),
        email: email.trim(),
      };

      if (password.trim()) {
        payload.current_password = currentPassword;
        payload.password = password;
        payload.password_confirmation = passwordConfirmation;
      }

      if (user?.personal_number) {
        payload.personal_bridge_enabled = personalBridgeEnabled;
        payload.personal_bridge_start_time = personalBridgeEnabled ? (personalBridgeStartTime || null) : null;
        payload.personal_bridge_end_time = personalBridgeEnabled ? (personalBridgeEndTime || null) : null;
      }

      await api.updateMe(payload);
      await refreshUser();
      setCurrentPassword('');
      setPassword('');
      setPasswordConfirmation('');

      toast({
        title: 'Profile updated',
        description: 'Your account details were saved successfully.',
      });
    } catch (error: any) {
      const message =
        error?.response?.data?.message ||
        Object.values(error?.response?.data?.errors || {}).flat()[0] ||
        'Failed to update profile.';

      toast({
        title: 'Update failed',
        description: String(message),
        variant: 'destructive',
      });
    } finally {
      setSaving(false);
    }
  };

  const onAvatarChange = async (file: File | null) => {
    if (!file) return;
    setUploadingAvatar(true);
    try {
      const formData = new FormData();
      formData.append('avatar', file);
      await api.uploadMeAvatar(formData);
      await refreshUser();
      toast({ title: 'Profile photo updated', description: 'Your display picture was uploaded.' });
    } catch (error: any) {
      const message =
        error?.response?.data?.message ||
        Object.values(error?.response?.data?.errors || {}).flat()[0] ||
        'Failed to upload profile photo.';
      toast({ title: 'Upload failed', description: String(message), variant: 'destructive' });
    } finally {
      setUploadingAvatar(false);
    }
  };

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
                <h1 className="text-xl md:text-2xl font-semibold text-slate-800">{tr("Edit Profile")}</h1>
                <p className="text-xs md:text-sm text-slate-600">Update your account identity and access details.</p>
              </div>
            </div>
            <div className="inline-flex items-center gap-2 rounded-full bg-white/80 border border-fuchsia-200 px-3 py-1 text-xs font-medium text-fuchsia-700">
              <Sparkles className="w-3.5 h-3.5" />
              Account Workspace
            </div>
          </div>
        </div>

        <div className="grid grid-cols-1 xl:grid-cols-[320px_1fr] gap-4">
          <div className="rounded-2xl border border-sky-100 bg-white/85 backdrop-blur-sm p-5 shadow-sm h-fit">
            <div className="flex items-center gap-3">
              <Avatar className="w-14 h-14 border border-sky-200">
                <AvatarImage src={user?.avatar_url || ''} alt={name || user?.name || 'User'} />
                <AvatarFallback className="bg-gradient-to-br from-sky-100 to-fuchsia-100 text-sky-700">
                  {(name || user?.name || 'U')
                    .split(' ')
                    .map((n) => n[0])
                    .join('')
                    .slice(0, 2)
                    .toUpperCase()}
                </AvatarFallback>
              </Avatar>
              <div className="min-w-0">
                <p className="text-sm font-semibold text-slate-800 truncate">{name || user?.name || 'User'}</p>
                <p className="text-xs text-slate-500 truncate">{email || user?.email || 'No email'}</p>
              </div>
            </div>
            <div className="mt-3">
              <label className="text-xs text-slate-500">Agent Display Picture</label>
              <input
                type="file"
                accept="image/*"
                disabled={uploadingAvatar}
                onChange={(e) => onAvatarChange(e.target.files?.[0] || null)}
                className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border file:border-slate-200 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-50"
              />
              {uploadingAvatar && <p className="text-[11px] text-sky-600 mt-1">{tr("Uploading image...")}</p>}
            </div>
            <div className="mt-4 rounded-xl border border-cyan-100 bg-gradient-to-r from-cyan-50 to-sky-50 px-3 py-2">
              <p className="text-xs font-medium text-cyan-700">Tip</p>
              <p className="text-xs text-cyan-600 mt-0.5">If changing password, you must enter your current password.</p>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white/90 backdrop-blur-sm p-4 md:p-6 shadow-sm">
            <div className="space-y-4">
              <div>
                <label className="text-sm font-medium text-slate-700 inline-flex items-center gap-2">
                  <User className="w-4 h-4 text-sky-600" />
                  {tr("Name")}
                </label>
                <input
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  className="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-300 focus:ring-2 focus:ring-sky-100 outline-none"
                  placeholder="Your name"
                />
              </div>

              <div>
                <label className="text-sm font-medium text-slate-700 inline-flex items-center gap-2">
                  <Mail className="w-4 h-4 text-cyan-600" />
                  {tr("Email")}
                </label>
                <input
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-cyan-300 focus:ring-2 focus:ring-cyan-100 outline-none"
                  placeholder="your@email.com"
                />
              </div>

              <div className="pt-2 border-t border-slate-100">
                <p className="text-sm font-medium text-slate-700 mb-3 inline-flex items-center gap-2">
                  <KeyRound className="w-4 h-4 text-fuchsia-600" />
                  Change Password (optional)
                </p>

                <div className="space-y-3">
                  <input
                    type="password"
                    value={currentPassword}
                    onChange={(e) => setCurrentPassword(e.target.value)}
                    className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-fuchsia-300 focus:ring-2 focus:ring-fuchsia-100 outline-none"
                    placeholder="Current password"
                  />
                  <input
                    type="password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-fuchsia-300 focus:ring-2 focus:ring-fuchsia-100 outline-none"
                    placeholder="New password (min 8 chars)"
                  />
                  <input
                    type="password"
                    value={passwordConfirmation}
                    onChange={(e) => setPasswordConfirmation(e.target.value)}
                    className="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-fuchsia-300 focus:ring-2 focus:ring-fuchsia-100 outline-none"
                    placeholder="Confirm new password"
                  />
                </div>
              </div>

              {user?.personal_number && (
                <div className="pt-2 border-t border-slate-100">
                  <p className="text-sm font-medium text-slate-700 mb-1">Personal Number Bridge Timing</p>
                  <p className="text-xs text-slate-500 mb-3">
                    When enabled, customer messages are forwarded to your personal number only within this daily time range.
                  </p>

                  <label className="inline-flex items-center gap-2 text-sm text-slate-700 mb-3">
                    <input
                      type="checkbox"
                      checked={personalBridgeEnabled}
                      onChange={(e) => setPersonalBridgeEnabled(e.target.checked)}
                      className="rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                    />
                    Enable timing window
                  </label>

                  <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                      <label className="text-xs text-slate-600">{tr("Start Time")}</label>
                      <input
                        type="time"
                        value={personalBridgeStartTime}
                        onChange={(e) => setPersonalBridgeStartTime(e.target.value)}
                        disabled={!personalBridgeEnabled}
                        className="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-300 focus:ring-2 focus:ring-sky-100 outline-none disabled:bg-slate-50 disabled:text-slate-400"
                      />
                    </div>
                    <div>
                      <label className="text-xs text-slate-600">{tr("End Time")}</label>
                      <input
                        type="time"
                        value={personalBridgeEndTime}
                        onChange={(e) => setPersonalBridgeEndTime(e.target.value)}
                        disabled={!personalBridgeEnabled}
                        className="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-300 focus:ring-2 focus:ring-sky-100 outline-none disabled:bg-slate-50 disabled:text-slate-400"
                      />
                    </div>
                  </div>
                </div>
              )}

              <div className="pt-2 flex items-center justify-end">
                <Button
                  onClick={onSave}
                  disabled={
                    saving ||
                    !name.trim() ||
                    !email.trim() ||
                    (user?.personal_number &&
                      personalBridgeEnabled &&
                      (!personalBridgeStartTime || !personalBridgeEndTime || personalBridgeStartTime === personalBridgeEndTime))
                  }
                  className="bg-gradient-to-r from-sky-600 to-fuchsia-600 hover:from-sky-700 hover:to-fuchsia-700 text-white"
                >
                  {saving ? (
                    'Saving...'
                  ) : (
                    <>
                      <Save className="w-4 h-4 mr-2" />
                      Save Profile
                    </>
                  )}
                </Button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Profile;
