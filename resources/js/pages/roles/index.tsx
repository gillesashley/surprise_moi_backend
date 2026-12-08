import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import Box from '@mui/material/Box';
import Typography from '@mui/material/Typography';
import { Pencil, Plus, Trash2 } from 'lucide-react';

interface RoleRow {
    id: number;
    name: string;
    slug: string;
    is_system: boolean;
    users_count: number;
}

interface Props {
    roles: RoleRow[];
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Roles',
        href: '/dashboard/roles',
    },
];

export default function RolesIndex({ roles }: Props) {
    const handleDelete = (role: RoleRow) => {
        if (
            window.confirm(
                `Delete the "${role.name}" role? This cannot be undone.`,
            )
        ) {
            router.delete(`/dashboard/roles/${role.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Roles" />
            <Box
                sx={{
                    display: 'flex',
                    height: '100%',
                    flex: 1,
                    flexDirection: 'column',
                    gap: 2,
                    p: 2,
                }}
            >
                <Card>
                    <CardHeader>
                        <Box
                            sx={{
                                display: 'flex',
                                flexDirection: 'row',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                gap: 2,
                            }}
                        >
                            <Box>
                                <CardTitle>Roles</CardTitle>
                                <CardDescription>
                                    Staff roles and the people assigned to them
                                </CardDescription>
                            </Box>
                            <Button asChild>
                                <Link href="/dashboard/roles/create">
                                    <Plus
                                        style={{
                                            marginRight: 8,
                                            width: 16,
                                            height: 16,
                                        }}
                                    />
                                    Create
                                </Link>
                            </Button>
                        </Box>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Slug</TableHead>
                                    <TableHead>Users</TableHead>
                                    <TableHead>Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {roles.map((role) => (
                                    <TableRow key={role.id}>
                                        <TableCell>
                                            <Link
                                                href={`/dashboard/roles/${role.id}`}
                                            >
                                                <Typography
                                                    component="span"
                                                    sx={{
                                                        fontSize: '0.875rem',
                                                        fontWeight: 500,
                                                    }}
                                                >
                                                    {role.name}
                                                </Typography>
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            <Typography
                                                component="span"
                                                sx={{
                                                    fontSize: '0.875rem',
                                                    color: 'text.secondary',
                                                }}
                                            >
                                                {role.slug}
                                            </Typography>
                                        </TableCell>
                                        <TableCell>
                                            {role.users_count}
                                        </TableCell>
                                        <TableCell>
                                            <Box
                                                sx={{
                                                    display: 'flex',
                                                    justifyContent: 'flex-end',
                                                    gap: 1,
                                                }}
                                            >
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/dashboard/roles/${role.id}`}
                                                    >
                                                        <Pencil
                                                            style={{
                                                                width: 16,
                                                                height: 16,
                                                            }}
                                                        />
                                                    </Link>
                                                </Button>
                                                {role.users_count === 0 &&
                                                    role.is_system ===
                                                        false && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                handleDelete(
                                                                    role,
                                                                )
                                                            }
                                                        >
                                                            <Trash2
                                                                style={{
                                                                    width: 16,
                                                                    height: 16,
                                                                    color: 'var(--destructive)',
                                                                }}
                                                            />
                                                        </Button>
                                                    )}
                                            </Box>
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {roles.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={4}>
                                            <Typography
                                                sx={{
                                                    py: 3,
                                                    textAlign: 'center',
                                                    color: 'text.secondary',
                                                    fontSize: '0.875rem',
                                                }}
                                            >
                                                No roles yet.
                                            </Typography>
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </Box>
        </AppLayout>
    );
}
