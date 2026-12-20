import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { home, register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Head, Link } from '@inertiajs/react';
import Box from '@mui/material/Box';
import IconButton from '@mui/material/IconButton';
import InputAdornment from '@mui/material/InputAdornment';
import Typography from '@mui/material/Typography';
import { Eye, EyeOff, Gift, MapPin, Wallet } from 'lucide-react';
import { useState } from 'react';

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}

const highlights = [
    {
        icon: Gift,
        title: 'Gifts & bespoke',
        body: 'Send a ready gift, or ask a maker to create something just for them.',
    },
    {
        icon: MapPin,
        title: 'Live delivery',
        body: 'Follow the order from the vendor to the door.',
    },
    {
        icon: Wallet,
        title: 'Orders & payouts',
        body: 'See what is pending, delivered, or paid — at a glance.',
    },
] as const;

const stats = [
    { value: 'Ghana', label: 'Where we work' },
    { value: 'Gifts', label: 'Marketplace' },
    { value: 'Makers', label: 'Vendors & riders' },
] as const;

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: LoginProps) {
    const [showPassword, setShowPassword] = useState(false);
    const year = new Date().getFullYear();

    return (
        <Box
            sx={{
                display: 'flex',
                minHeight: '100svh',
                bgcolor: 'background.default',
                color: 'text.primary',
            }}
        >
            <Head title="Log in" />

            <Box
                component="main"
                sx={{
                    display: 'flex',
                    flex: { xs: '1 1 auto', md: '1 1 46%' },
                    flexDirection: 'column',
                    minWidth: 0,
                    px: { xs: 3, sm: 5, lg: 7 },
                    py: 3,
                }}
            >
                <Link
                    href={home()}
                    style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: 10,
                        width: 'fit-content',
                        color: 'inherit',
                        textDecoration: 'none',
                    }}
                >
                    <Box
                        sx={{
                            display: 'flex',
                            width: 36,
                            height: 36,
                            flexShrink: 0,
                            alignItems: 'center',
                            justifyContent: 'center',
                            borderRadius: '10px',
                            border: '1px solid',
                            borderColor: (theme) =>
                                theme.palette.mode === 'dark'
                                    ? 'rgba(180, 77, 201, 0.35)'
                                    : 'rgba(131, 14, 152, 0.14)',
                            bgcolor: (theme) =>
                                theme.palette.mode === 'dark'
                                    ? 'rgba(250, 245, 252, 0.96)'
                                    : 'rgba(131, 14, 152, 0.06)',
                        }}
                    >
                        <AppLogoIcon
                            src="/images/logo-purple.svg"
                            alt=""
                            style={{ width: 22, height: 22 }}
                        />
                    </Box>
                    <Typography
                        component="span"
                        sx={{
                            fontSize: '0.95rem',
                            fontWeight: 600,
                            letterSpacing: '-0.02em',
                        }}
                    >
                        SurpriseMoi
                    </Typography>
                </Link>

                    <Box
                        sx={{
                            display: 'flex',
                            flex: 1,
                            alignItems: 'center',
                            justifyContent: 'center',
                            py: { xs: 4, md: 6 },
                        }}
                    >
                    <Box sx={{ width: '100%', maxWidth: '24rem' }}>
                        <Typography variant="h5" sx={{ fontWeight: 500 }}>
                            Log in to your account
                        </Typography>
                        <Typography
                            variant="body2"
                            color="text.secondary"
                            sx={{ mt: 1, mb: 3 }}
                        >
                            Enter your email and password below to log in
                        </Typography>

                        {status && (
                            <Typography
                                role="status"
                                variant="body2"
                                color="success.main"
                                sx={{ mb: 2, fontWeight: 500 }}
                            >
                                {status}
                            </Typography>
                        )}

                        <Form
                            {...store.form()}
                            resetOnSuccess={['password']}
                            style={{
                                display: 'flex',
                                flexDirection: 'column',
                                gap: 24,
                            }}
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Box sx={{ display: 'grid', gap: 1 }}>
                                        <Label htmlFor="email">
                                            Email address
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            name="email"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="email"
                                            placeholder="email@example.com"
                                        />
                                        <InputError message={errors.email} />
                                    </Box>

                                    <Box sx={{ display: 'grid', gap: 1 }}>
                                        <Label htmlFor="password">
                                            Password
                                        </Label>
                                        <Input
                                            id="password"
                                            type={
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            }
                                            name="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Password"
                                            endAdornment={
                                                <InputAdornment position="end">
                                                    <IconButton
                                                        type="button"
                                                        aria-label={
                                                            showPassword
                                                                ? 'Hide password'
                                                                : 'Show password'
                                                        }
                                                        aria-pressed={
                                                            showPassword
                                                        }
                                                        onClick={() =>
                                                            setShowPassword(
                                                                (visible) =>
                                                                    !visible,
                                                            )
                                                        }
                                                        edge="end"
                                                        sx={{
                                                            color: 'text.secondary',
                                                        }}
                                                    >
                                                        {showPassword ? (
                                                            <EyeOff
                                                                size={18}
                                                                aria-hidden
                                                            />
                                                        ) : (
                                                            <Eye
                                                                size={18}
                                                                aria-hidden
                                                            />
                                                        )}
                                                    </IconButton>
                                                </InputAdornment>
                                            }
                                        />
                                        <InputError message={errors.password} />
                                    </Box>

                                    <Box
                                        sx={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'space-between',
                                            gap: 2,
                                        }}
                                    >
                                        <Box
                                            sx={{
                                                display: 'flex',
                                                alignItems: 'center',
                                                gap: 1.5,
                                            }}
                                        >
                                            <Checkbox
                                                id="remember"
                                                name="remember"
                                                tabIndex={3}
                                            />
                                            <Label htmlFor="remember">
                                                Remember me
                                            </Label>
                                        </Box>
                                        {canResetPassword && (
                                            <TextLink
                                                href={request()}
                                                tabIndex={5}
                                                style={{
                                                    marginLeft: 'auto',
                                                    fontSize: '0.875rem',
                                                    textDecoration: 'underline',
                                                    textUnderlineOffset: '4px',
                                                }}
                                            >
                                                Forgot password?
                                            </TextLink>
                                        )}
                                    </Box>

                                    <Button
                                        type="submit"
                                        tabIndex={4}
                                        disabled={processing}
                                        data-test="login-button"
                                        sx={{ width: '100%' }}
                                    >
                                        {processing && <Spinner />}
                                        Log in
                                    </Button>

                                    {canRegister && (
                                        <Typography
                                            variant="body2"
                                            color="text.secondary"
                                            sx={{ textAlign: 'center' }}
                                        >
                                            Don&apos;t have an account?{' '}
                                            <TextLink
                                                href={register()}
                                                tabIndex={5}
                                            >
                                                Sign up
                                            </TextLink>
                                        </Typography>
                                    )}
                                </>
                            )}
                        </Form>
                    </Box>
                </Box>

                <Typography variant="caption" color="text.secondary">
                    © {year} SurpriseMoi
                </Typography>
            </Box>

            <Box
                component="aside"
                aria-label="About SurpriseMoi"
                sx={{
                    display: { xs: 'none', md: 'flex' },
                    flex: '1.15 1 54%',
                    flexDirection: 'column',
                    justifyContent: 'space-between',
                    gap: 4,
                    minHeight: '100svh',
                    px: { md: 5, lg: 7 },
                    py: 6,
                    color: 'secondary.contrastText',
                    bgcolor: 'secondary.main',
                }}
            >
                <Box>
                    <Typography
                        component="p"
                        sx={{
                            fontSize: '0.65rem',
                            fontWeight: 600,
                            letterSpacing: '0.14em',
                            textTransform: 'uppercase',
                            color: 'warning.main',
                        }}
                    >
                        Dashboard
                    </Typography>
                    <Typography
                        component="h2"
                        sx={{
                            mt: 2,
                            maxWidth: 520,
                            color: 'inherit',
                            fontSize: { md: '2rem', lg: '2.5rem' },
                            fontWeight: 600,
                            letterSpacing: '-0.02em',
                            lineHeight: 1.15,
                        }}
                    >
                        Surprise someone in moments.
                    </Typography>
                    <Typography
                        variant="body2"
                        sx={{ mt: 2, maxWidth: 460, color: 'inherit' }}
                    >
                        Gifts, bespoke orders, and live delivery — one dashboard
                        for every surprise you send.
                    </Typography>

                    <Box
                        sx={{
                            display: 'grid',
                            gap: 1.5,
                            mt: 4,
                            maxWidth: 520,
                        }}
                    >
                        {highlights.map((item) => {
                            const Icon = item.icon;

                            return (
                                <Box
                                    key={item.title}
                                    sx={{
                                        display: 'flex',
                                        gap: 1.75,
                                        alignItems: 'flex-start',
                                        p: 2,
                                        borderRadius: 1,
                                        border: '1px solid',
                                        borderColor: 'rgba(250, 250, 250, 0.16)',
                                    }}
                                >
                                    <Box
                                        aria-hidden
                                        sx={{
                                            display: 'flex',
                                            flexShrink: 0,
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                            width: 36,
                                            height: 36,
                                            borderRadius: '10px',
                                            bgcolor: 'primary.main',
                                            color: 'primary.contrastText',
                                        }}
                                    >
                                        <Icon size={18} aria-hidden />
                                    </Box>
                                    <Box>
                                        <Typography
                                            sx={{
                                                color: 'inherit',
                                                fontWeight: 600,
                                                fontSize: '0.95rem',
                                            }}
                                        >
                                            {item.title}
                                        </Typography>
                                        <Typography
                                            variant="body2"
                                            sx={{ mt: 0.25, color: 'inherit' }}
                                        >
                                            {item.body}
                                        </Typography>
                                    </Box>
                                </Box>
                            );
                        })}
                    </Box>
                </Box>

                <Box
                    sx={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(3, minmax(0, 1fr))',
                        gap: 2,
                        pt: 3,
                        borderTop: '1px solid',
                        borderColor: 'rgba(250, 250, 250, 0.16)',
                    }}
                >
                    {stats.map((stat) => (
                        <Box key={stat.value}>
                            <Typography
                                sx={{
                                    color: 'inherit',
                                    fontSize: '1rem',
                                    fontWeight: 600,
                                }}
                            >
                                {stat.value}
                            </Typography>
                            <Typography
                                sx={{
                                    mt: 0.5,
                                    color: 'warning.main',
                                    fontSize: '0.65rem',
                                    fontWeight: 600,
                                    letterSpacing: '0.14em',
                                    textTransform: 'uppercase',
                                }}
                            >
                                {stat.label}
                            </Typography>
                        </Box>
                    ))}
                </Box>
            </Box>
        </Box>
    );
}
