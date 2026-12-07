import {
  BarChart3,
  BedDouble,
  Bot,
  Boxes,
  Building,
  Car,
  ClipboardCheck,
  Crown,
  Dumbbell,
  Flower2,
  Gem,
  Globe,
  Landmark,
  Layers,
  Leaf,
  Megaphone,
  PartyPopper,
  ShieldAlert,
  Shirt,
  Smartphone,
  Sparkles,
  TrendingUp,
  UsersRound,
  UtensilsCrossed,
  Wallet,
  Wine,
  type LucideIcon,
} from "lucide-react";

const ICON_MAP: Record<string, LucideIcon> = {
  BarChart3,
  BedDouble,
  Bot,
  Boxes,
  Building,
  Car,
  ClipboardCheck,
  Crown,
  Dumbbell,
  Flower2,
  Gem,
  Globe,
  Landmark,
  Layers,
  Leaf,
  Megaphone,
  PartyPopper,
  ShieldAlert,
  Shirt,
  Smartphone,
  Sparkles,
  TrendingUp,
  UsersRound,
  UtensilsCrossed,
  Wallet,
  Wine,
};

export function ModuleIcon({
  name,
  className = "w-4 h-4",
}: {
  name: string;
  className?: string;
}) {
  const Icon = ICON_MAP[name] ?? Layers;
  return <Icon className={className} />;
}

