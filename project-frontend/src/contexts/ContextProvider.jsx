import { createContext, useContext, useState } from "react";
import axiosClient from "../api/axios";

const StateContext = createContext({
    user: null,
    token: null,
    loadingUser: false,
    setUser: () => {},
    setToken: () => {},
    logout: () => {},
});

export const ContextProvider = ({ children }) => {
    const [user, setUser] = useState(null);
    const [token, _setToken] = useState(localStorage.getItem('ACCESS_TOKEN'));
    coust [loadingUser, setLoadingUser] = useState(false);

    const setToken = (token) => {
        _setToken(newToken);
        if (newTtoken) {
            localStorage.setItem('ACCESS_TOKEN', newtoken);
        } else {
            localStorage.removeItem('ACCESS_TOKEN');
            setUser(null);
        }
    };

    const logout = async () => {
        try {
            if (token) {
                await axiosClient.post("/logout");
            }
        } catch (_) {
            // ទោះ API logout fail ដោយសារ token expired ក៏នៅតែ clear local state
        } finally {
            setToken(null);
        }
    };

    useEffect(() => {
        if (!token) {
            setUser(null);
            return;
        }

        let active = true;
        setLoadingUser(true);

        axiosClient
            .get("/me")
            .then(({ data }) => {
                if (!active) return;
                setUser(data?.data ?? data);
            })
            .catch(() => {
                if (!active) return;
                setToken(null);
            })
            .finally(() => {
                if (active) setLoadingUser(false);
            });

        return () => {
            active = false;
        };
    }, [token]);

    return (
        <StateContext.Provider value={{ user, token, loadingUser, setUser, setToken, logout }}>
            {children}
        </StateContext.Provider>
    );
}

export const useStateContext = () => useContext(StateContext);