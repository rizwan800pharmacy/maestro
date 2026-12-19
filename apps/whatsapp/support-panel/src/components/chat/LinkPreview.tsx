import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { ExternalLink, Play } from 'lucide-react';

interface LinkPreviewProps {
  url: string;
}

export const LinkPreview: React.FC<LinkPreviewProps> = ({ url }) => {
  // Check if it's a YouTube URL
  const youtubeRegex = /(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/;
  const match = url.match(youtubeRegex);

  if (match) {
    const videoId = match[1];
    const thumbnailUrl = `https://img.youtube.com/vi/${videoId}/hqdefault.jpg`;

    return (
      <div
        className="mt-2 p-3 border rounded-lg bg-muted/10 hover:bg-muted/20 cursor-pointer transition-colors"
        onClick={() => window.open(url, '_blank')}
      >
        <div className="flex gap-3">
          <div className="relative w-20 h-16 rounded overflow-hidden bg-muted">
            <img
              src={thumbnailUrl}
              alt="YouTube thumbnail"
              className="w-full h-full object-cover"
              loading="lazy"
              onError={(e) => {
                // Fallback to default thumbnail
                (e.target as HTMLImageElement).src = `https://img.youtube.com/vi/${videoId}/default.jpg`;
              }}
            />
            <div className="absolute inset-0 flex items-center justify-center bg-black/20">
              <Play className="w-6 h-6 text-white" fill="currentColor" />
            </div>
          </div>
          <div className="flex-1 min-w-0">
            <h4 className="text-sm font-medium line-clamp-2">YouTube Video</h4>
            <p className="text-xs text-muted-foreground mt-1">{tr("Click to watch")}</p>
            <div className="flex items-center gap-1 mt-2 text-xs text-primary">
              <ExternalLink className="w-3 h-3" />
              <span>YouTube</span>
            </div>
          </div>
        </div>
      </div>
    );
  }

  // For other URLs, show a general link preview
  try {
    const urlObj = new URL(url);
    const domain = urlObj.hostname;
    const faviconUrl = `https://www.google.com/s2/favicons?domain=${domain}&sz=32`;

    return (
      <div
        className="mt-2 p-3 border rounded-lg bg-muted/10 hover:bg-muted/20 cursor-pointer transition-colors"
        onClick={() => window.open(url, '_blank')}
      >
        <div className="flex gap-3">
          <div className="w-8 h-8 rounded flex items-center justify-center bg-muted">
            <img
              src={faviconUrl}
              alt={`${domain} favicon`}
              className="w-6 h-6"
              onError={(e) => {
                // Fallback to link icon
                const parent = (e.target as HTMLElement).parentElement;
                if (parent) {
                  parent.innerHTML = '<svg class="w-6 h-6 text-muted-foreground" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>';
                }
              }}
            />
          </div>
          <div className="flex-1 min-w-0">
            <h4 className="text-sm font-medium line-clamp-1">{domain}</h4>
            <p className="text-xs text-muted-foreground mt-1 truncate">{url}</p>
            <div className="flex items-center gap-1 mt-2 text-xs text-primary">
              <ExternalLink className="w-3 h-3" />
              <span>{tr("Link")}</span>
            </div>
          </div>
        </div>
      </div>
    );
  } catch {
    return null;
  }
};