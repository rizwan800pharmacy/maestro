import type { NextConfig } from 'next';
const config: NextConfig = { output: 'standalone', devIndicators: false, allowedDevOrigins: ['127.0.0.1'], transpilePackages: ['@logisti/ui'], images: { unoptimized: true }, experimental: { agentUpgrade: 'security', proxyClientMaxBodySize: '25mb' } };
export default config;
