import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import Box from '@mui/material/Box';
import Typography from '@mui/material/Typography';
import { ArrowLeft } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface PermissionItem {
    key: string;
    group: string;
    label: string;
    kind: string;
    sort: number;
}

interface PermissionGroup {
    group: string;
    permissions: PermissionItem[];
}

interface RolePayload {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    permissions: string[];
}

interface Props {
    role: RolePayload | null;
    readOnly: boolean;
    groups: PermissionGroup[];
}

interface AreaRow {
    label: string;
    viewKey?: string;
    manageKey?: string;
}

function areaRows(permissions: PermissionItem[]): AreaRow[] {
    const rows: AreaRow[] = [];

    for (const permission of permissions) {
        let row = rows.find((item) => item.label === permission.label);

        if (!row) {
            row = { label: permission.label };
            rows.push(row);
        }

        if (permission.kind === 'view') {
            row.viewKey = permission.key;
        }

        if (permission.kind === 'manage') {
            row.manageKey = permission.key;
        }
    }

    return rows;
}

function withImpliedViews(keys: string[], groups: PermissionGroup[]): string[] {
    const selected = new Set(keys);

    for (const group of groups) {
        for (const row of areaRows(group.permissions)) {
            if (row.manageKey && selected.has(row.manageKey) && row.viewKey) {
                selected.add(row.viewKey);
            }
        }
    }

    return [...selected];
}

function errorText(value: unknown): string | null {
    if (typeof value === 'string' && value !== '') {
        return value;
    }

    if (Array.isArray(value) && typeof value[0] === 'string') {
        return value[0];
    }

    return null;
}

export default function RoleEdit({ role, readOnly, groups }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Roles',
            href: '/dashboard/roles',
        },
        {
            title: role ? role.name : 'Create',
            href: role
                ? `/dashboard/roles/${role.id}`
                : '/dashboard/roles/create',
        },
    ];

    const [name, setName] = useState(role?.name ?? '');
    const [description, setDescription] = useState(role?.description ?? '');
    const [selected, setSelected] = useState<string[]>(() =>
        withImpliedViews(role?.permissions ?? [], groups),
    );
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, unknown>>({});

    const has = (key: string | undefined): boolean =>
        key !== undefined && selected.includes(key);

    const setView = (row: AreaRow, checked: boolean) => {
        setSelected((current) => {
            const next = new Set(current);
            const manageOn = row.manageKey ? next.has(row.manageKey) : false;

            if (!row.viewKey) {
                return current;
            }

            // Manage keeps view checked until manage itself is unchecked.
            if (checked || manageOn) {
                next.add(row.viewKey);
            } else {
                next.delete(row.viewKey);
            }

            return [...next];
        });
    };

    const setManage = (row: AreaRow, checked: boolean) => {
        setSelected((current) => {
            const next = new Set(current);

            if (!row.manageKey) {
                return current;
            }

            if (checked) {
                next.add(row.manageKey);

                if (row.viewKey) {
                    next.add(row.viewKey);
                }
            } else {
                next.delete(row.manageKey);
            }

            return [...next];
        });
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();

        if (readOnly) {
            return;
        }

        const payload = {
            name,
            description: description.trim() === '' ? null : description,
            permissions: withImpliedViews(selected, groups),
        };

        const options = {
            onStart: () => {
                setProcessing(true);
                setErrors({});
            },
            onFinish: () => setProcessing(false),
            onError: (formErrors: Record<string, unknown>) =>
                setErrors(formErrors),
        };

        if (role) {
            router.put(`/dashboard/roles/${role.id}`, payload, options);
        } else {
            router.post('/dashboard/roles', payload, options);
        }
    };

    const nameError = errorText(errors.name);
    const descriptionError = errorText(errors.description);
    const permissionError =
        errorText(errors.permissions) ??
        errorText(
            Object.entries(errors).find(([key]) =>
                key.startsWith('permissions.'),
            )?.[1],
        );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={role ? role.name : 'Create Role'} />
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
                <Box>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/dashboard/roles">
                            <ArrowLeft
                                style={{
                                    marginRight: 8,
                                    width: 16,
                                    height: 16,
                                }}
                            />
                            Back to Roles
                        </Link>
                    </Button>
                </Box>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {role ? role.name : 'Create Role'}
                        </CardTitle>
                        <CardDescription>
                            {readOnly
                                ? 'This system role cannot be changed.'
                                : 'Name the role and choose what it can view or manage.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Box
                            component="form"
                            onSubmit={handleSubmit}
                            sx={{
                                display: 'flex',
                                flexDirection: 'column',
                                gap: 2,
                            }}
                        >
                            <Box
                                sx={{
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: 1,
                                }}
                            >
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    value={name}
                                    onChange={(event) =>
                                        setName(event.target.value)
                                    }
                                    required
                                    disabled={readOnly}
                                />
                                {nameError && (
                                    <Typography
                                        sx={{
                                            fontSize: '0.875rem',
                                            color: 'error.main',
                                        }}
                                    >
                                        {nameError}
                                    </Typography>
                                )}
                            </Box>

                            <Box
                                sx={{
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: 1,
                                }}
                            >
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={description}
                                    onChange={(event) =>
                                        setDescription(event.target.value)
                                    }
                                    rows={3}
                                    disabled={readOnly}
                                />
                                {descriptionError && (
                                    <Typography
                                        sx={{
                                            fontSize: '0.875rem',
                                            color: 'error.main',
                                        }}
                                    >
                                        {descriptionError}
                                    </Typography>
                                )}
                            </Box>

                            <Box
                                sx={{
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: 1,
                                }}
                            >
                                <Label>Slug</Label>
                                <Typography
                                    sx={{
                                        fontSize: '0.875rem',
                                        color: 'text.secondary',
                                    }}
                                >
                                    {role?.slug ??
                                        'Set from the name when you save.'}
                                </Typography>
                            </Box>

                            <Box
                                sx={{
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: 3,
                                    mt: 1,
                                }}
                            >
                                {groups.map((group) => (
                                    <Box key={group.group}>
                                        <Typography
                                            sx={{
                                                fontSize: '0.875rem',
                                                fontWeight: 600,
                                                mb: 1,
                                            }}
                                        >
                                            {group.group}
                                        </Typography>
                                        <Box
                                            sx={{
                                                display: 'grid',
                                                gridTemplateColumns:
                                                    '1fr 88px 88px',
                                                alignItems: 'center',
                                                columnGap: 1,
                                                rowGap: 0.5,
                                            }}
                                        >
                                            <Box />
                                            <Typography
                                                sx={{
                                                    fontSize: '0.75rem',
                                                    color: 'text.secondary',
                                                }}
                                            >
                                                View
                                            </Typography>
                                            <Typography
                                                sx={{
                                                    fontSize: '0.75rem',
                                                    color: 'text.secondary',
                                                }}
                                            >
                                                Manage
                                            </Typography>
                                            {areaRows(group.permissions).map(
                                                (row) => {
                                                    const manageOn = has(
                                                        row.manageKey,
                                                    );

                                                    return (
                                                        <Box
                                                            key={row.label}
                                                            sx={{
                                                                display: 'grid',
                                                                gridColumn:
                                                                    '1 / -1',
                                                                gridTemplateColumns:
                                                                    '1fr 88px 88px',
                                                                alignItems:
                                                                    'center',
                                                                columnGap: 1,
                                                            }}
                                                        >
                                                            <Typography
                                                                sx={{
                                                                    fontSize:
                                                                        '0.875rem',
                                                                }}
                                                            >
                                                                {row.label}
                                                            </Typography>
                                                            <Box>
                                                                {row.viewKey && (
                                                                    <Checkbox
                                                                        checked={
                                                                            has(
                                                                                row.viewKey,
                                                                            ) ||
                                                                            manageOn
                                                                        }
                                                                        disabled={
                                                                            readOnly ||
                                                                            manageOn
                                                                        }
                                                                        onCheckedChange={(
                                                                            checked,
                                                                        ) =>
                                                                            setView(
                                                                                row,
                                                                                checked ===
                                                                                    true,
                                                                            )
                                                                        }
                                                                        aria-label={`${row.label} view`}
                                                                    />
                                                                )}
                                                            </Box>
                                                            <Box>
                                                                {row.manageKey && (
                                                                    <Checkbox
                                                                        checked={
                                                                            manageOn
                                                                        }
                                                                        disabled={
                                                                            readOnly
                                                                        }
                                                                        onCheckedChange={(
                                                                            checked,
                                                                        ) =>
                                                                            setManage(
                                                                                row,
                                                                                checked ===
                                                                                    true,
                                                                            )
                                                                        }
                                                                        aria-label={`${row.label} manage`}
                                                                    />
                                                                )}
                                                            </Box>
                                                        </Box>
                                                    );
                                                },
                                            )}
                                        </Box>
                                    </Box>
                                ))}
                            </Box>

                            {permissionError && (
                                <Typography
                                    sx={{
                                        fontSize: '0.875rem',
                                        color: 'error.main',
                                    }}
                                >
                                    {permissionError}
                                </Typography>
                            )}

                            {!readOnly && (
                                <Box sx={{ display: 'flex', gap: 1 }}>
                                    <Button type="submit" disabled={processing}>
                                        {processing
                                            ? 'Saving...'
                                            : role
                                              ? 'Save Role'
                                              : 'Create Role'}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        asChild
                                    >
                                        <Link href="/dashboard/roles">
                                            Cancel
                                        </Link>
                                    </Button>
                                </Box>
                            )}
                        </Box>
                    </CardContent>
                </Card>
            </Box>
        </AppLayout>
    );
}
