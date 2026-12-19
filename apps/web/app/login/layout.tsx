import { privatePageMetadata } from "../lib/seo";
export const metadata = { ...privatePageMetadata, title: "Continue" };
export default function Layout({ children }: { children: React.ReactNode }) { return children; }
