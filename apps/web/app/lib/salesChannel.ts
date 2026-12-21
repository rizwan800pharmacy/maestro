// This is a client-declared channel used for attribution, not proof of app identity.
export function salesChannel(): 'website' | 'mobile_app' {
 try { return localStorage.getItem('maestro-sales-channel') === 'mobile_app' ? 'mobile_app' : 'website'; }
 catch { return 'website'; }
}
export function channelHeaders(): Record<string,string> {
 const channel=salesChannel();
 try { const platform=localStorage.getItem('maestro-app-platform'); if(channel==='mobile_app'&&(platform==='ios'||platform==='android'))return {'X-Maestro-Channel':channel,'X-Maestro-Platform':platform}; }
 catch { /* Use channel without a device claim. */ }
 return {'X-Maestro-Channel':channel,...(channel==='website'?{'X-Maestro-Platform':'web'}:{})};
}
