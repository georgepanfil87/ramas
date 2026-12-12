import { useEffect } from 'react';
import { Navigate } from 'react-router';
import { useTransactionSheet } from './TransactionSheet';

/** /add (bookmarks, older links): opens T2 over the transaction list. */
export function AddTransactionRoute() {
    const sheet = useTransactionSheet();

    useEffect(() => {
        sheet.openNew();
    }, [sheet]);

    return <Navigate to="/transactions" replace />;
}
