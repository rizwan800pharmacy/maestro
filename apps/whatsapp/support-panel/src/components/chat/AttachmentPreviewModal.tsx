import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import {
  Download,
  X,
  FileText,
  Image as ImageIcon,
  Video,
  File,
  Eye,
  ZoomIn,
  ZoomOut
} from 'lucide-react';

interface AttachmentPreviewModalProps {
  isOpen: boolean;
  onClose: () => void;
  attachment: {
    name: string;
    size: number;
    type: string;
    url?: string;
    caption?: string;
  } | null;
}

export const AttachmentPreviewModal: React.FC<AttachmentPreviewModalProps> = ({
  isOpen,
  onClose,
  attachment
}) => {
  const [zoom, setZoom] = React.useState(1);

  if (!attachment) return null;

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
  };

  const getFileIcon = (fileType: string) => {
    if (fileType.startsWith('image/')) {
      return <ImageIcon className="w-8 h-8 text-blue-500" />;
    } else if (fileType.startsWith('video/')) {
      return <Video className="w-8 h-8 text-red-500" />;
    } else if (fileType.includes('pdf')) {
      return <FileText className="w-8 h-8 text-red-600" />;
    } else if (fileType.includes('document') || fileType.includes('word')) {
      return <FileText className="w-8 h-8 text-blue-600" />;
    } else {
      return <File className="w-8 h-8 text-gray-500" />;
    }
  };

  const getFileTypeLabel = (fileType: string) => {
    if (fileType.startsWith('image/')) return 'Image';
    if (fileType.startsWith('video/')) return 'Video';
    if (fileType.startsWith('audio/')) return 'Audio';
    if (fileType.includes('pdf')) return 'PDF Document';
    if (fileType.includes('document') || fileType.includes('word')) return 'Word Document';
    if (fileType.includes('spreadsheet') || fileType.includes('excel')) return 'Spreadsheet';
    return 'File';
  };

  const handleDownload = () => {
    if (attachment.url) {
      const link = document.createElement('a');
      link.href = attachment.url;
      link.download = attachment.name;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
  };

  const handleZoomIn = () => setZoom(prev => Math.min(prev + 0.25, 3));
  const handleZoomOut = () => setZoom(prev => Math.max(prev - 0.25, 0.25));
  const resetZoom = () => setZoom(1);

  return (
    <Dialog open={isOpen} onOpenChange={onClose}>
      <DialogContent className="max-w-4xl max-h-[90vh] overflow-hidden">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            {getFileIcon(attachment.type)}
            <span className="truncate">{attachment.name}</span>
          </DialogTitle>
        </DialogHeader>

        <div className="space-y-4">
          {/* File Info */}
          <div className="flex items-center justify-between text-sm text-muted-foreground bg-muted/50 p-3 rounded-lg">
            <div className="flex items-center gap-4">
              <span>{tr("Type:")} {getFileTypeLabel(attachment.type)}</span>
              <span>{tr("Size:")} {formatFileSize(attachment.size)}</span>
            </div>
            <div className="flex gap-2">
              {attachment.type.startsWith('image/') && (
                <>
                  <Button variant="outline" size="sm" onClick={handleZoomOut}>
                    <ZoomOut className="w-4 h-4" />
                  </Button>
                  <Button variant="outline" size="sm" onClick={resetZoom}>
                    {Math.round(zoom * 100)}%
                  </Button>
                  <Button variant="outline" size="sm" onClick={handleZoomIn}>
                    <ZoomIn className="w-4 h-4" />
                  </Button>
                </>
              )}
              <Button variant="outline" size="sm" onClick={handleDownload}>
                <Download className="w-4 h-4 mr-2" />
                {tr("Download")}
              </Button>
            </div>
          </div>

          {/* Preview Content */}
          <div className="flex justify-center items-center min-h-[400px] bg-muted/20 rounded-lg overflow-hidden">
            {attachment.type.startsWith('image/') ? (
              <div className="relative overflow-auto w-full h-[60vh] md:w-[600px] md:h-[400px]">
                {attachment.url ? (
                  <img
                    src={attachment.url}
                    alt={attachment.name}
                    className="w-full h-full object-contain transition-transform duration-200"
                    style={{ transform: `scale(${zoom})` }}
                    onError={(e) => {
                      (e.target as HTMLElement).style.display = 'none';
                      const fallback = (e.target as HTMLElement).nextElementSibling as HTMLElement;
                      if (fallback) fallback.style.display = 'flex';
                    }}
                  />
                ) : null}
                {/* Fallback */}
                <div
                  className="w-full h-64 flex flex-col items-center justify-center text-muted-foreground"
                  style={{ display: attachment.url ? 'none' : 'flex' }}
                >
                  {getFileIcon(attachment.type)}
                  <span className="text-sm mt-2">{tr("Image unavailable")}</span>
                </div>
              </div>
            ) : attachment.type.startsWith('video/') ? (
              <div className="w-full max-w-2xl">
                {attachment.url ? (
                  <video
                    src={attachment.url}
                    controls
                    className="w-full rounded-lg"
                    preload="metadata"
                  >
                    Your browser does not support the video tag.
                  </video>
                ) : (
                  <div className="w-full h-64 flex flex-col items-center justify-center text-muted-foreground">
                    {getFileIcon(attachment.type)}
                    <span className="text-sm mt-2">{tr("Video unavailable")}</span>
                  </div>
                )}
              </div>
            ) : attachment.type.startsWith('audio/') ? (
              <div className="w-full max-w-md">
                {attachment.url ? (
                  <audio
                    src={attachment.url}
                    controls
                    className="w-full"
                    preload="metadata"
                  />
                ) : (
                  <div className="w-full h-32 flex flex-col items-center justify-center text-muted-foreground">
                    {getFileIcon(attachment.type)}
                    <span className="text-sm mt-2">{tr("Audio unavailable")}</span>
                  </div>
                )}
              </div>
            ) : (
              /* Document/File Preview */
              <div className="w-full max-w-2xl">
                <div className="flex flex-col items-center justify-center p-8 text-center">
                  {getFileIcon(attachment.type)}
                  <h3 className="text-lg font-semibold mt-4 mb-2">{attachment.name}</h3>
                  <p className="text-muted-foreground mb-4">
                    {getFileTypeLabel(attachment.type)} • {formatFileSize(attachment.size)}
                  </p>
                  {attachment.url ? (
                    <div className="flex gap-3">
                      <Button onClick={() => window.open(attachment.url, '_blank')}>
                        <Eye className="w-4 h-4 mr-2" />
                        {tr("Open File")}
                      </Button>
                      <Button variant="outline" onClick={handleDownload}>
                        <Download className="w-4 h-4 mr-2" />
                        {tr("Download")}
                      </Button>
                    </div>
                  ) : (
                    <p className="text-muted-foreground">{tr("File not available")}</p>
                  )}
                </div>
              </div>
            )}
          </div>

          {/* Caption */}
          {attachment.caption && (
            <div className="bg-muted/50 p-3 rounded-lg">
              <p className="text-sm">{attachment.caption}</p>
            </div>
          )}

          {/* Actions */}
          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={onClose}>
              <X className="w-4 h-4 mr-2" />
              {tr("Close")}
            </Button>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  );
};