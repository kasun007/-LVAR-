import type { ReactNode, ButtonHTMLAttributes, InputHTMLAttributes } from "react";
export interface Colour { name: string; hex: string }
export type Garment = "dress" | "shirt" | "top" | "trousers" | "skirt" | "bag" | "drape";
export interface Product { name: string; price: number; colours: Colour[]; category?: string; label?: "New arrival" | "Bestseller"; sizes?: string[]; soldOut?: string[]; href?: string; image?: string; imageAlt?: string; garment?: Garment }
export interface BagItem { name: string; colour: string; size: string; price: number; qty: number; image?: string; garment?: Garment; tone?: string }
export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> { variant?: "primary" | "secondary" | "quiet" | "line"; size?: "sm"; full?: boolean; busy?: boolean; onDark?: boolean; href?: string; children: ReactNode }
export interface IconButtonProps { icon: "search" | "user" | "bag" | "heart" | "x" | "menu" | "plus" | "minus" | "chevron" | "check" | "alert" | "zoom"; label: string; count?: number; pressed?: boolean; onClick?: () => void }
export interface HeaderProps { brand?: string; links?: string[]; split?: number; current?: string; bagCount?: number; overlay?: boolean; menuOpen?: boolean; onBag?: () => void; onSearch?: () => void; onAccount?: () => void }
export interface AnnouncementBarProps { children: ReactNode; href?: string }
export interface CampaignHeroProps { image?: string; alt?: string; title: string; subtitle?: string; links?: { label: string; href?: string }[]; children?: ReactNode }
export interface SearchPanelProps { query?: string; products?: Product[]; suggestions?: string[]; onChange?: (query: string) => void }
export interface FooterProps { brand?: string }
export interface PlateProps { garment?: Garment; view?: "front" | "back" | "detail"; tone?: string; ground?: "beige" | "ivory" | "sand" | "charcoal"; ratio?: string; alt?: string }
export interface ProductCardProps { product: Product; wished?: boolean; open?: boolean; onAdd?: (product: Product, colour: string, size: string) => void; onWish?: (product: Product, wished: boolean) => void; onQuickView?: (product: Product) => void }
export interface QuickViewProps { product: Product; onAdd?: (product: Product, colour: string, size: string) => void; onClose?: () => void; onDetails?: () => void }
export interface FilterBarProps { categories?: string[]; value?: string; sort?: string; count?: number; onChange?: (category: string) => void; onSort?: (sort: string) => void }
export interface ColourSwatchesProps { colours: Colour[]; value?: string; small?: boolean; label?: string; onChange?: (name: string) => void }
export interface SizeSelectorProps { sizes?: string[]; soldOut?: string[]; value?: string; error?: string; onChange?: (size: string) => void; onGuide?: () => void }
export interface QuantityStepperProps { value: number; min?: number; max?: number; label?: string; onChange?: (value: number) => void }
export interface AccordionProps { items: { title: string; body: ReactNode }[]; open?: number }
export interface BagDrawerProps { open?: boolean; lines: BagItem[]; delivery?: number; inline?: boolean; onClose?: () => void; onCheckout?: () => void; onChange?: (lines: BagItem[]) => void }
export interface OrderTotalsProps { subtotal: number; delivery?: number; deliveryLabel?: string }
export interface FieldProps extends InputHTMLAttributes<HTMLInputElement> { label: string; hint?: string; error?: string; options?: string[]; optional?: boolean }
export interface ChoiceListProps { legend: string; name: string; options: { id: string; label: string; note?: string; price?: number }[]; value?: string; onChange?: (id: string) => void }
export interface ToastProps { product: string; title?: string; detail?: string; garment?: Garment; tone?: string; action?: string; onAction?: () => void; onClose?: () => void }
export interface ProductSkeletonProps {}
export interface EmptyStateProps { kind?: "bag" | "wishlist"; title?: string; text?: string; action?: string; onAction?: () => void }
export interface DataTableProps { caption: string; columns: { key: string; label: string; num?: boolean; status?: boolean }[]; rows: Record<string, ReactNode>[] }
export interface StatusTextProps { status: string }
export function formatLKR(amount: number): string;
