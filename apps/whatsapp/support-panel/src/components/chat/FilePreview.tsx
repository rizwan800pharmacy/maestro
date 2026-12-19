import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import {
  FileText,
  Image as ImageIcon,
  Video,
  Music,
  X,
  Download,
  File,
  FileImage,
  FileVideo,
  FileAudio,
  Eye,
  EyeOff
} from 'lucide-react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';

interface FilePreviewProps {
  file: File;
  onRemove: (index: number) => void;
  index: number;
}

export const FilePreview: React.FC<FilePreviewProps> = ({ file, onRemove, index }) => {
  const [previewUrl, setPreviewUrl] = useState<string | null>(null);
  const [showPreview, setShowPreview] = useState(false);

  // Generate preview for images
  useEffect(() => {
    if (file.type.startsWith('image/')) {
      const url = URL.createObjectURL(file);
      setPreviewUrl(url);
      return () => URL.revokeObjectURL(url);
    }
  }, [file]);

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
  };

  const getFileIcon = () => {
    if (file.type.startsWith('image/')) {
      return <FileImage className="w-8 h-8 text-blue-500" />;
    } else if (file.type.startsWith('video/')) {
      return <FileVideo className="w-8 h-8 text-red-500" />;
    } else if (file.type.startsWith('audio/')) {
      return <FileAudio className="w-8 h-8 text-green-500" />;
    } else if (file.type.includes('pdf')) {
      return <FileText className="w-8 h-8 text-red-600" />;
    } else if (file.type.includes('document') || file.type.includes('word')) {
      return <FileText className="w-8 h-8 text-blue-600" />;
    } else {
      return <File className="w-8 h-8 text-gray-500" />;
    }
  };

  const getFileTypeLabel = () => {
    if (file.type.startsWith('image/')) return 'Image';
    if (file.type.startsWith('video/')) return 'Video';
    if (file.type.startsWith('audio/')) return 'Audio';
    if (file.type.includes('pdf')) return 'PDF';
    if (file.type.includes('document') || file.type.includes('word')) return 'Document';
    return 'File';
  };

  return (
    <>
      {/* File Card */}
      <div
        className="relative group bg-card/80 rounded-lg border border-border/50 overflow-hidden hover:bg-card transition-colors cursor-pointer"
        onClick={() => setShowPreview(true)}
      >
        {/* Thumbnail */}
        <div className="w-20 h-20 flex items-center justify-center bg-muted/30">
          {file.type.startsWith('image/') ? (
            <img
              src={previewUrl || undefined}
              alt={file.name}
              className="w-full h-full object-cover"
            />
          ) : (
            <div className="flex flex-col items-center justify-center">
              {getFileIcon()}
              <span className="text-xs font-bold mt-1">
                {file.type.includes('pdf') ? 'PDF' :
                 file.type.includes('document') || file.type.includes('word') ? 'DOC' : 'FILE'}
              </span>
            </div>
          )}

          {/* Overlay on hover */}
          <div className="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
            <Eye className="w-5 h-5 text-white" />
          </div>
        </div>

        {/* File info */}
        <div className="p-2">
          <div className="text-xs font-medium text-foreground truncate w-16" title={file.name}>
            {file.name}
          </div>
          <div className="text-xs text-muted-foreground">
            {formatFileSize(file.size)}
          </div>
        </div>

        {/* Remove button */}
        <Button
          variant="ghost"
          size="sm"
          className="absolute top-1 right-1 h-5 w-5 p-0 hover:bg-destructive/80 bg-destructive/60 opacity-0 group-hover:opacity-100 transition-opacity"
          onClick={(e) => {
            e.stopPropagation();
            onRemove(index);
          }}
        >
          <X className="w-3 h-3 text-white" />
        </Button>
      </div>

      {/* Preview Modal */}
      <Dialog open={showPreview} onOpenChange={setShowPreview}>
        <DialogContent className="max-w-2xl">
          <DialogHeader>
            <DialogTitle className="flex items-center gap-2">
              {getFileIcon()}
              {file.name}
            </DialogTitle>
          </DialogHeader>

          <div className="space-y-4">
            {/* File details */}
            <div className="flex items-center gap-4 text-sm text-muted-foreground">
              <span>{tr("Type:")} {getFileTypeLabel()}</span>
              <span>{tr("Size:")} {formatFileSize(file.size)}</span>
            </div>

            {/* Preview content */}
            <div className="flex justify-center">
              {file.type.startsWith('image/') ? (
                <div className="max-w-full max-h-96">
                  {previewUrl ? (
                    <img
                      src={previewUrl}
                      alt={file.name}
                      className="max-w-full max-h-96 object-contain rounded-lg"
                    />
                  ) : (
                    <div className="w-64 h-48 bg-muted/50 rounded-lg flex items-center justify-center">
                      <ImageIcon className="w-12 h-12 text-muted-foreground" />
                    </div>
                  )}
                </div>
              ) : file.type.startsWith('video/') ? (
                <div className="max-w-full max-h-96">
                  <video
                    src={previewUrl || undefined}
                    controls
                    className="max-w-full max-h-96 rounded-lg"
                    preload="metadata"
                  >
                    Your browser does not support the video tag.
                  </video>
                </div>
              ) : (
                <div className="w-64 h-48 bg-muted/50 rounded-lg flex flex-col items-center justify-center gap-2">
                  {getFileIcon()}
                  <span className="text-sm text-muted-foreground">{tr("Preview not available")}</span>
                  <span className="text-xs text-muted-foreground text-center px-4">
                    {file.name}
                  </span>
                </div>
              )}
            </div>

            {/* Actions */}
            <div className="flex justify-end gap-2">
              <Button
                variant="outline"
                onClick={() => onRemove(index)}
                className="text-destructive hover:text-destructive"
              >
                <X className="w-4 h-4 mr-2" />
                {tr("Remove")}
              </Button>
              <Button onClick={() => setShowPreview(false)}>
                {tr("Close")}
              </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </>
  );
};