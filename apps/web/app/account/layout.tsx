import { privatePageMetadata } from "../lib/seo";
export const metadata = { ...privatePageMetadata, title: "My account" };
export default function Layout({ children }: { children: React.ReactNode }) { return children; }
