import Link from "next/link";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";

export default function HomePage() {
  return (
    <main className="min-h-screen grid place-items-center bg-[#f7f8fa] p-6">
      <Card className="w-full max-w-2xl lg:max-w-4xl rounded-[4px] border-[#e5e8ee]">
        <CardHeader>
          <p className="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#00687f]">
            Multi-Tenant Hospitality Cloud
          </p>
          <CardTitle className="text-3xl text-[#0d223c]">
            Aurelia HMS — Hotel Management Platform
          </CardTitle>
          <CardDescription className="text-sm">
            Every hotel gets its own isolated workspace with room inventory, front-desk
            operations, housekeeping board, and Rust dynamic pricing engine.
          </CardDescription>
        </CardHeader>
        <CardContent className="flex flex-wrap gap-3">
          <Button asChild className="rounded-[3px] bg-[#0d223c] hover:bg-[#163459]">
            <Link href="/register">Register Your Hotel</Link>
          </Button>
          <Button asChild variant="outline" className="rounded-[3px]">
            <Link href="/login">Hotel Sign In</Link>
          </Button>
          <Button asChild variant="secondary" className="rounded-[3px]">
            <Link href="/dashboard">Open HMS Dashboard</Link>
          </Button>
        </CardContent>
      </Card>
    </main>
  );
}
