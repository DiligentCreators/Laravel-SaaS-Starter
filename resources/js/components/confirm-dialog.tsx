import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    confirmLabel: string;
    tier?: 1 | 2;
    confirmValue?: string;
    destructive?: boolean;
    onConfirm: () => void;
};

export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    tier = 1,
    confirmValue = '',
    destructive = false,
    onConfirm,
}: ConfirmDialogProps) {
    const [typed, setTyped] = useState('');
    const matches = tier === 1 || typed === confirmValue;

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    setTyped('');
                }
                onOpenChange(next);
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                {tier === 2 ? (
                    <div className="grid gap-2">
                        <Label htmlFor="confirm-typed">
                            Type {confirmValue} to confirm
                        </Label>
                        <Input
                            id="confirm-typed"
                            value={typed}
                            onChange={(event) => setTyped(event.target.value)}
                            autoComplete="off"
                        />
                    </div>
                ) : null}
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant={destructive ? 'destructive' : 'default'}
                        disabled={!matches}
                        onClick={() => {
                            onConfirm();
                            setTyped('');
                            onOpenChange(false);
                        }}
                    >
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
