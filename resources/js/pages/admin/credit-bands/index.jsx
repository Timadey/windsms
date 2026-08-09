import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Head, router } from '@inertiajs/react';
import { Coins, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../../layouts/app-layout.jsx';

export default function CreditBandsIndex({ bands, settings }) {
    const [showBandDialog, setShowBandDialog] = useState(false);
    const [editingBand, setEditingBand] = useState(null);
    const [bandForm, setBandForm] = useState({
        min_units: '',
        price_per_unit: '',
    });
    const [settingsForm, setSettingsForm] = useState({
        sms_price_per_part: settings.sms_price_per_part,
        credit_markup_percent: settings.credit_markup_percent,
    });

    const openCreateDialog = () => {
        setEditingBand(null);
        setBandForm({ min_units: '', price_per_unit: '' });
        setShowBandDialog(true);
    };

    const openEditDialog = (band) => {
        setEditingBand(band);
        setBandForm({
            min_units: band.min_units,
            price_per_unit: band.price_per_unit,
        });
        setShowBandDialog(true);
    };

    const handleBandSubmit = () => {
        const payload = {
            min_units: parseInt(bandForm.min_units, 10) || 0,
            price_per_unit: parseFloat(bandForm.price_per_unit) || 0,
        };

        if (editingBand) {
            router.put(`/admin/credit-bands/${editingBand.id}`, payload);
        } else {
            router.post('/admin/credit-bands', payload);
        }

        setShowBandDialog(false);
    };

    const handleToggleActive = (band) => {
        router.put(`/admin/credit-bands/${band.id}`, {
            min_units: band.min_units,
            price_per_unit: band.price_per_unit,
            is_active: !band.is_active,
        });
    };

    const handleDelete = (band) => {
        if (
            confirm(
                `Delete credit band with minimum of ${band.min_units} credits?`,
            )
        ) {
            router.delete(`/admin/credit-bands/${band.id}`);
        }
    };

    const handleSettingsSubmit = () => {
        router.post('/admin/credit-bands/settings', settingsForm);
    };

    return (
        <AppLayout>
            <Head title="Admin - Credit Bands" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b p-6">
                            <div>
                                <h2 className="text-2xl font-semibold">
                                    Credit Price Bands
                                </h2>
                                <p className="mt-1 text-sm text-gray-600">
                                    Tiered pricing per credit. Each band applies
                                    from its minimum up to the next band's
                                    minimum minus one. The top band extends
                                    upward indefinitely.
                                </p>
                            </div>
                            <Button onClick={openCreateDialog} className="gap-2">
                                <Plus className="h-4 w-4" />
                                Add Band
                            </Button>
                        </div>

                        <div className="p-6">
                            {bands.length > 0 ? (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Min Units</TableHead>
                                            <TableHead>
                                                Price per Credit (₦)
                                            </TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Actions</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {bands.map((band) => (
                                            <TableRow key={band.id}>
                                                <TableCell className="font-medium">
                                                    {band.min_units.toLocaleString()}
                                                </TableCell>
                                                <TableCell>
                                                    ₦
                                                    {Number(
                                                        band.price_per_unit,
                                                    ).toFixed(2)}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            band.is_active
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {band.is_active
                                                            ? 'Active'
                                                            : 'Inactive'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex gap-2">
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                openEditDialog(
                                                                    band,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                handleToggleActive(
                                                                    band,
                                                                )
                                                            }
                                                        >
                                                            {band.is_active
                                                                ? 'Deactivate'
                                                                : 'Activate'}
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                handleDelete(
                                                                    band,
                                                                )
                                                            }
                                                        >
                                                            <Trash2 className="h-4 w-4 text-red-500" />
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            ) : (
                                <div className="py-12 text-center text-gray-500">
                                    No credit bands yet. Add a band to enable
                                    credit purchases.
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Pricing Settings */}
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center gap-2 border-b p-6">
                            <Coins className="h-5 w-5 text-gray-500" />
                            <div>
                                <h2 className="text-xl font-semibold">
                                    SMS Charging Settings
                                </h2>
                                <p className="mt-1 text-sm text-gray-600">
                                    Controls how many credits are charged per
                                    SMS message.
                                </p>
                            </div>
                        </div>
                        <div className="space-y-4 p-6">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="sms_price_per_part">
                                        Price per SMS Part (credits)
                                    </Label>
                                    <Input
                                        id="sms_price_per_part"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={settingsForm.sms_price_per_part}
                                        onChange={(e) =>
                                            setSettingsForm({
                                                ...settingsForm,
                                                sms_price_per_part:
                                                    e.target.value,
                                            })
                                        }
                                    />
                                    <p className="text-xs text-gray-500">
                                        Used to pre-validate wallet balance and
                                        as a fallback when the provider does not
                                        report the actual charge.
                                    </p>
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="credit_markup_percent">
                                        Markup (%) on provider charge
                                    </Label>
                                    <Input
                                        id="credit_markup_percent"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={
                                            settingsForm.credit_markup_percent
                                        }
                                        onChange={(e) =>
                                            setSettingsForm({
                                                ...settingsForm,
                                                credit_markup_percent:
                                                    e.target.value,
                                            })
                                        }
                                    />
                                    <p className="text-xs text-gray-500">
                                        Applied on top of the provider's actual
                                        credit charge per message.
                                    </p>
                                </div>
                            </div>
                            <div className="flex justify-end">
                                <Button onClick={handleSettingsSubmit}>
                                    Save Settings
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Band Dialog */}
            <Dialog open={showBandDialog} onOpenChange={setShowBandDialog}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editingBand ? 'Edit Credit Band' : 'Add Credit Band'}
                        </DialogTitle>
                        <DialogDescription>
                            Set the minimum units and the price per credit for
                            this tier.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="space-y-2">
                            <Label htmlFor="min_units">Minimum Units</Label>
                            <Input
                                id="min_units"
                                type="number"
                                min="1"
                                placeholder="100"
                                value={bandForm.min_units}
                                onChange={(e) =>
                                    setBandForm({
                                        ...bandForm,
                                        min_units: e.target.value,
                                    })
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="price_per_unit">
                                Price per Credit (₦)
                            </Label>
                            <Input
                                id="price_per_unit"
                                type="number"
                                step="0.01"
                                min="0.01"
                                placeholder="5.00"
                                value={bandForm.price_per_unit}
                                onChange={(e) =>
                                    setBandForm({
                                        ...bandForm,
                                        price_per_unit: e.target.value,
                                    })
                                }
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setShowBandDialog(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                onClick={handleBandSubmit}
                                disabled={
                                    !bandForm.min_units ||
                                    !bandForm.price_per_unit
                                }
                            >
                                {editingBand ? 'Save Changes' : 'Create Band'}
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
