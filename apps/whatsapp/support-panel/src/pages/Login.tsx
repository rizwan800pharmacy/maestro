import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/hooks/use-toast';
import { useTheme } from '@/hooks/useTheme';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Loader2, Eye, EyeOff, CheckCircle } from 'lucide-react';
import { branding } from '@/config/branding';

const Login = () => {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const { login, loading } = useAuth();
  const { toast } = useToast();
  const { actualTheme } = useTheme();
  const isDark = actualTheme === 'dark';

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    try {
      await login(email, password);
      toast({
        title: "Signed In",
        description: "Redirecting to your workspace...",
        icon: <CheckCircle className="h-5 w-5 text-green-600" />,
        className: "border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-100"
      });
    } catch (err: any) {
      const errorMessage = err.message && !err.message.includes('url') ? err.message : 'Please check your credentials.';
      toast({
        title: "Sign-in Failed",
        description: errorMessage,
        variant: "destructive",
      });
    }
  };
  
  return (
    <div 
      className={`min-h-screen w-full flex items-center justify-center ${
        isDark 
          ? 'bg-gradient-to-br from-slate-800 via-slate-700 to-slate-800' 
          : 'bg-white'
      }`}
      style={{
        paddingTop: 'env(safe-area-inset-top)',
        paddingBottom: 'env(safe-area-inset-bottom)',
        paddingLeft: 'env(safe-area-inset-left)',
        paddingRight: 'env(safe-area-inset-right)'
      }}
    >
      <div className="flex-1 flex items-center justify-center p-4">
        <Card className={`w-full max-w-md backdrop-blur-xl ${
          isDark 
            ? 'bg-slate-800/80 border-slate-600' 
            : 'bg-white border-slate-200'
          } shadow-2xl transition-colors duration-300`}>
          <CardHeader className="text-center space-y-2">
            <div className="flex justify-center mb-2">
              <div className={`bg-slate-900 rounded-xl px-4 py-3`}>
                <img
                  src={branding.appLogoUrl}
                  alt={`${branding.appName} Logo`}
                  className="h-14 w-auto max-w-[180px] object-contain"
                />
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <form onSubmit={(e) => handleSubmit(e)} className="space-y-4">
              <div className={`space-y-2 ${isDark ? 'text-slate-300' : 'text-gray-800'}`}>
                <Label htmlFor="email" className={isDark ? 'text-slate-300' : ''}>{tr("Email")}</Label>
                <Input
                  id="email"
                  type="email"
                  placeholder={tr("Enter your email")}
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  required
                  disabled={loading}
                  className={isDark ? 'bg-slate-700/50 border-slate-600 text-slate-200 placeholder:text-slate-500' : ''}
                />
              </div>
              <div className={`space-y-2 ${isDark ? 'text-slate-300' : 'text-gray-800'}`}>
                <Label htmlFor="password" className={isDark ? 'text-slate-300' : ''}>{tr("Password")}</Label>
                <div className="relative">
                  <Input
                    id="password"
                    type={showPassword ? 'text' : 'password'}
                    placeholder={tr("Enter your password")}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    required
                    disabled={loading}
                    className={`pr-10 ${isDark ? 'bg-slate-700/50 border-slate-600 text-slate-200 placeholder:text-slate-500' : ''}`}
                  />
                  <button
                    type="button"
                    className="absolute inset-y-0 right-0 pr-3 flex items-center"
                    onClick={() => setShowPassword(!showPassword)}
                    disabled={loading}
                  >
                    {showPassword ? (
                      <EyeOff className={`h-4 w-4 ${isDark ? 'text-slate-400' : 'text-gray-400'}`} />
                    ) : (
                      <Eye className={`h-4 w-4 ${isDark ? 'text-slate-400' : 'text-gray-400'}`} />
                    )}
                  </button>
                </div>
              </div>
              
              
              <Button
                type="submit"
                className={`w-full ${
                  isDark 
                    ? 'bg-blue-600/80 border-blue-500 hover:bg-blue-500/80' 
                    : 'bg-blue-600/80 border-blue-800/30 hover:bg-blue-500/80'
                } backdrop-blur-sm transition-all duration-300 shadow-lg`}
                disabled={loading}
              >
                {loading ? (
                  <>
                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                    {tr("Signing in...")}
                  </>
                ) : (
                  branding.loginButtonText
                )}
              </Button>
            </form>
            
            {branding.loginHelpText ? (
              <div className="mt-6 text-center">
                <p className={`text-sm ${isDark ? 'text-slate-400' : 'text-slate-500'}`}>
                  {branding.loginHelpText}
                </p>
              </div>
            ) : null}
            <div className="mt-4 text-center">
              <p className={`text-xs ${isDark ? 'text-slate-500' : 'text-slate-500'}`}>
                v{branding.appVersion}
              </p>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  );
};

export default Login;
