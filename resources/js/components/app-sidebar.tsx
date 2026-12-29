import { Link, usePage } from '@inertiajs/react';
import { ChartNoAxesCombined, Database, LayoutGrid, ShieldCheck, Wallet } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, screener } from '@/routes';
import { index as dataIndex } from '@/routes/data';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    { title: 'Recommendations', href: '/recommendations', icon: ChartNoAxesCombined },
    { title: 'Halal screener', href: screener(), icon: ShieldCheck },
];

export function AppSidebar() {
    const { canOperate } = usePage().props;
    const items = canOperate
        ? [
              ...mainNavItems,
              { title: 'Paper trading', href: '/trading', icon: Wallet },
              { title: 'Data operations', href: dataIndex(), icon: Database },
          ]
        : mainNavItems;
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
